<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Controller;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusMondialRelayPlugin\Api\MondialRelayException;
use GoldenMarket\SyliusMondialRelayPlugin\Api\PickupPointClient;
use GoldenMarket\SyliusMondialRelayPlugin\Entity\PickupPoint;
use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Psr\Log\LoggerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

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
    ) {
    }

    public function search(Request $request): JsonResponse
    {
        $this->cart($request->query->getString('_token'));
        $country = strtoupper($request->query->getString('country'));
        $postcode = trim($request->query->getString('postcode'));
        if (1 !== preg_match('/^[A-Z]{2}$/', $country) || 1 !== preg_match('/^[0-9A-Z -]{2,10}$/i', $postcode)) {
            return new JsonResponse(['points' => []], 422);
        }

        try {
            return new JsonResponse(['points' => $this->client->search($this->settings(), $country, $postcode)]);
        } catch (MondialRelayException $exception) {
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
        if (!$shipment instanceof ShipmentInterface || null === $country || 1 !== preg_match('/^[0-9]{6}$/', $number)) {
            return new JsonResponse([], 422);
        }

        try {
            $points = $this->client->search($this->settings(), $country, '', $number);
        } catch (MondialRelayException $exception) {
            $this->logger->error('Mondial Relay: ' . $exception->getMessage(), ['exception' => $exception]);

            return new JsonResponse([], 502);
        }
        foreach ($points as $point) {
            if ($point->number === $number && $point->country === $country) {
                $chosen = $this->mondialRelay->pickupPoint($shipment) ?? new PickupPoint($shipment);
                $chosen->choose($point);
                $this->entityManager->persist($chosen);
                $this->entityManager->flush();

                return new JsonResponse(['point' => $point]);
            }
        }

        return new JsonResponse([], 422);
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
