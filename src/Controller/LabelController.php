<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Controller;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusMondialRelayPlugin\Api\Address;
use GoldenMarket\SyliusMondialRelayPlugin\Api\LabelClient;
use GoldenMarket\SyliusMondialRelayPlugin\Api\LabelRequest;
use GoldenMarket\SyliusMondialRelayPlugin\Api\MondialRelayException;
use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Psr\Log\LoggerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Core\Repository\ShipmentRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** Creates the label of one shipment, once: a second click creates nothing. */
final class LabelController
{
    /** @param ShipmentRepositoryInterface<ShipmentInterface> $shipmentRepository */
    public function __construct(
        #[Autowire(service: 'sylius.repository.shipment')]
        private readonly ShipmentRepositoryInterface $shipmentRepository,
        private readonly MondialRelay $mondialRelay,
        private readonly LabelClient $client,
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(Request $request, int $id): RedirectResponse
    {
        if (!$this->csrfTokenManager->isTokenValid(new CsrfToken(PickupPointController::TOKEN . $id, $request->request->getString('_token')))) {
            throw new AccessDeniedHttpException('Invalid token.');
        }
        $shipment = $this->shipmentRepository->find($id);
        $order = $shipment instanceof ShipmentInterface ? $shipment->getOrder() : null;
        if (!$shipment instanceof ShipmentInterface || !$order instanceof OrderInterface) {
            throw new NotFoundHttpException('Unknown shipment.');
        }

        [$type, $message] = $this->entityManager->wrapInTransaction(fn (): array => $this->create($shipment, $order, $request->request->getInt('weight')));
        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add($type, $message);
        }

        return new RedirectResponse($this->urlGenerator->generate('sylius_admin_order_show', ['id' => $order->getId()]));
    }

    /** @return array{string, string} flash type and translation key */
    private function create(ShipmentInterface $shipment, OrderInterface $order, int $weight): array
    {
        $settings = $this->mondialRelay->settings();
        $point = $this->mondialRelay->pickupPoint($shipment);
        $address = $order->getShippingAddress();
        if (null === $point || null === $address || !$settings->canCreateLabels()) {
            return ['error', 'golden_market_mondial_relay.label.not_possible'];
        }
        // Locked so that two clicks cannot buy two labels.
        $this->entityManager->refresh($point, LockMode::PESSIMISTIC_WRITE);
        if (null !== $point->getShipmentNumber()) {
            return ['info', 'golden_market_mondial_relay.label.exists'];
        }
        if ($weight < 10) {
            return ['error', 'golden_market_mondial_relay.label.weight'];
        }

        try {
            $label = $this->client->create($settings, new LabelRequest(
                (string) $order->getNumber(),
                $weight,
                $point->getCountry(),
                $point->getNumber(),
                new Address('', '', $settings->getSenderName(), $settings->getSenderStreet(), $settings->getSenderPostcode(), $settings->getSenderCity(), $settings->getSenderCountry(), $settings->getSenderPhone(), $settings->getSenderEmail()),
                new Address((string) $address->getFirstName(), (string) $address->getLastName(), (string) $address->getCompany(), (string) $address->getStreet(), (string) $address->getPostcode(), (string) $address->getCity(), (string) $address->getCountryCode(), (string) $address->getPhoneNumber(), (string) $order->getCustomer()?->getEmail()),
            ));
        } catch (MondialRelayException $exception) {
            $this->logger->error('Mondial Relay: ' . $exception->getMessage(), ['exception' => $exception]);

            return ['error', 'golden_market_mondial_relay.label.refused'];
        }
        $point->record($label);
        $shipment->setTracking($label->shipmentNumber);

        return ['success', 'golden_market_mondial_relay.label.created'];
    }
}
