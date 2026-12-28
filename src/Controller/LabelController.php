<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Controller;

use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusMondialRelayPlugin\Api\Address;
use GoldenMarket\SyliusMondialRelayPlugin\Api\CountryCode;
use GoldenMarket\SyliusMondialRelayPlugin\Api\LabelClient;
use GoldenMarket\SyliusMondialRelayPlugin\Api\LabelRequest;
use GoldenMarket\SyliusMondialRelayPlugin\Api\MondialRelayException;
use GoldenMarket\SyliusMondialRelayPlugin\Api\Phone;
use GoldenMarket\SyliusMondialRelayPlugin\Api\UnknownOutcomeException;
use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Psr\Log\LoggerInterface;
use Sylius\Component\Core\Model\OrderInterface;
use Sylius\Component\Core\Model\ShipmentInterface;
use Sylius\Component\Core\Repository\ShipmentRepositoryInterface;
use Sylius\Component\Payment\Encryption\Exception\EncryptionException;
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

        $flashes = $this->entityManager->wrapInTransaction(fn (): array => $this->create($shipment, $request->request->getInt('weight')));
        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            foreach ($flashes as [$type, $message]) {
                $session->getFlashBag()->add($type, $message);
            }
        }

        return new RedirectResponse($this->urlGenerator->generate('sylius_admin_order_show', ['id' => $order->getId()]));
    }

    /** @return list<array{string, string}> flash types and translation keys */
    private function create(ShipmentInterface $shipment, int $weight): array
    {
        $settings = $this->mondialRelay->settings();
        $point = $this->mondialRelay->pickupPoint($shipment);
        $order = $shipment->getOrder();
        $address = $order instanceof OrderInterface ? $order->getShippingAddress() : null;
        if (null === $point || !$order instanceof OrderInterface || null === $address || !$settings->canCreateLabels()) {
            return [['error', 'golden_market_mondial_relay.label.not_possible']];
        }
        // Locked so that two clicks cannot buy two labels.
        $this->entityManager->refresh($point, LockMode::PESSIMISTIC_WRITE);
        if (null !== $point->getShipmentNumber()) {
            return [['info', 'golden_market_mondial_relay.label.exists']];
        }
        $blocker = $this->mondialRelay->labelBlocker($shipment);
        if (null !== $blocker) {
            return [['error', 'golden_market_mondial_relay.label.blocked_' . $blocker]];
        }
        if ($weight < 10) {
            return [['error', 'golden_market_mondial_relay.label.weight']];
        }

        try {
            $label = $this->client->create($settings, new LabelRequest(
                (string) $order->getNumber(),
                $weight,
                $point->getCountry(),
                $point->getNumber(),
                new Address('', '', $settings->getSenderName(), $settings->getSenderStreet(), $settings->getSenderPostcode(), $settings->getSenderCity(), $settings->getSenderCountry(), $settings->getSenderPhone(), $settings->getSenderEmail()),
                new Address((string) $address->getFirstName(), (string) $address->getLastName(), (string) $address->getCompany(), (string) $address->getStreet(), (string) $address->getPostcode(), (string) $address->getCity(), CountryCode::forService((string) $address->getCountryCode()), (string) $address->getPhoneNumber(), (string) $order->getCustomer()?->getEmail()),
            ));
        } catch (UnknownOutcomeException $exception) {
            $this->logger->critical('Mondial Relay: unknown outcome, check the account before retrying.', ['order' => $order->getNumber(), 'exception' => $exception]);

            return [['error', 'golden_market_mondial_relay.label.unknown']];
        } catch (MondialRelayException|EncryptionException $exception) {
            $this->logger->error('Mondial Relay: ' . $exception->getMessage(), ['exception' => $exception]);

            return [['error', 'golden_market_mondial_relay.label.refused']];
        }
        // Written before anything is saved: the number must survive a failure of the database.
        $this->logger->error('Mondial Relay shipment created.', ['order' => $order->getNumber(), 'shipment' => $label->shipmentNumber, 'warnings' => $label->warnings]);
        $point->record($label);
        $shipment->setTracking($label->shipmentNumber);

        $flashes = [['success', 'golden_market_mondial_relay.label.created']];
        $phone = (string) $address->getPhoneNumber();
        if ('' !== $phone && '' === Phone::accepted($phone, CountryCode::forService((string) $address->getCountryCode()))) {
            $flashes[] = ['info', 'golden_market_mondial_relay.label.phone_left_out'];
        }
        if ($label->ignoredTheDeliveryPlace()) {
            $flashes[] = ['error', 'golden_market_mondial_relay.label.place_ignored'];
        } elseif ([] !== $label->warnings) {
            $flashes[] = ['info', 'golden_market_mondial_relay.label.warnings'];
        }

        return $flashes;
    }
}
