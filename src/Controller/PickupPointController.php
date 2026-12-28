<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Controller;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusMondialRelayPlugin\Api\CountryCode;
use GoldenMarket\SyliusMondialRelayPlugin\Api\MondialRelayException;
use GoldenMarket\SyliusMondialRelayPlugin\Api\PickupPointClient;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\PickupPoint;
use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Psr\Log\LoggerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Payment\Encryption\Exception\EncryptionException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/** Both calls work on the visitor's own cart only, and are refused when it is empty. */
final class PickupPointController
{
    public const TOKEN = 'golden_market_mondial_relay';

    public function __construct(
        private readonly CartContextInterface $cartContext,
        private readonly PickupPointClient $client,
        private readonly MondialRelay $mondialRelay,
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly LoggerInterface $logger,
        private readonly CacheInterface $cache,
        #[Autowire(service: 'golden_market_mondial_relay.limiter')]
        private readonly RateLimiterFactory $limiter,
    ) {
    }

    public function search(Request $request): JsonResponse
    {
        $this->cart($request->query->getString('_token'));
        $country = CountryCode::forService(strtoupper($request->query->getString('country')));
        $postcode = trim($request->query->getString('postcode'));
        if (1 !== preg_match('/^[A-Z]{2}$/', $country) || 1 !== preg_match('/^[0-9A-Z -]{2,10}$/i', $postcode)) {
            return new JsonResponse(['points' => []], 422);
        }

        $settings = $this->settings();

        try {
            // The same postcode gives the same points for a while: asked once.
            $points = $this->cache->get(
                'golden_market_mondial_relay.' . hash('xxh128', $settings->getBrand() . $settings->getDeliveryMode() . $country . $postcode),
                function (ItemInterface $item) use ($request, $settings, $country, $postcode): array {
                    $item->expiresAfter(600);
                    $this->limit($request);

                    return $this->client->search($settings, $country, $postcode);
                },
            );

            return new JsonResponse(['points' => $points]);
        } catch (MondialRelayException|EncryptionException $exception) {
            $this->logger->error('Mondial Relay: ' . $exception->getMessage(), ['exception' => $exception]);

            return new JsonResponse(['points' => []], 502);
        }
    }

    /** Only the number is taken from the browser: the address is asked to Mondial Relay again. */
    public function select(Request $request): JsonResponse
    {
        $cart = $this->cart($request->request->getString('_token'));
        $number = $request->request->getString('number');
        $shipment = null;
        foreach ($cart->getShipments() as $candidate) {
            if ((string) $candidate->getId() === $request->request->getString('shipment')) {
                $shipment = $candidate;
            }
        }
        $country = $cart->getShippingAddress()?->getCountryCode();
        $country = null === $country ? null : CountryCode::forService($country);
        if (!$shipment instanceof ShipmentInterface || null === $country || 1 !== preg_match('/^[0-9]{6}$/', $number)) {
            return new JsonResponse([], 422);
        }

        $settings = $this->settings();
        $this->limit($request);

        try {
            $points = $this->client->search($settings, $country, '', $number);
        } catch (MondialRelayException|EncryptionException $exception) {
            $this->logger->error('Mondial Relay: ' . $exception->getMessage(), ['exception' => $exception]);

            return new JsonResponse([], 502);
        }
        foreach ($points as $point) {
            if ($point->number === $number && $point->country === $country) {
                $chosen = $this->mondialRelay->pickupPoint($shipment) ?? new PickupPoint($shipment);
                $chosen->choose($point);
                $this->entityManager->persist($chosen);

                try {
                    $this->entityManager->flush();
                } catch (UniqueConstraintViolationException) {
                    // Two clicks at once: the other one saved the point.
                    return new JsonResponse([], 409);
                }

                return new JsonResponse(['point' => $point]);
            }
        }

        return new JsonResponse([], 422);
    }

    /** Every call that reaches Mondial Relay is made with the merchant's account. */
    private function limit(Request $request): void
    {
        if (!$this->limiter->create((string) $request->getClientIp())->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException();
        }
    }

    private function cart(string $token): OrderInterface
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken(self::TOKEN, $token))) {
            throw new AccessDeniedHttpException('Invalid token.');
        }
        $cart = $this->cartContext->getCart();
        if (!$cart instanceof OrderInterface || $cart->getItems()->isEmpty()) {
            throw new NotFoundHttpException('No cart.');
        }

        return $cart;
    }

    private function settings(): \GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings
    {
        $settings = $this->mondialRelay->settings();
        if (!$settings->canSearch()) {
            throw new NotFoundHttpException('Mondial Relay is not configured.');
        }

        return $settings;
    }
}
