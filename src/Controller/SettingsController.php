<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Controller;

use Doctrine\ORM\EntityManagerInterface;
use GoldenMarket\SyliusMondialRelayPlugin\Form\SettingsType;
use GoldenMarket\SyliusMondialRelayPlugin\Repository\MondialRelay;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

final class SettingsController
{
    public function __construct(
        private readonly MondialRelay $mondialRelay,
        private readonly EntityManagerInterface $entityManager,
        private readonly FormFactoryInterface $formFactory,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly Environment $twig,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        $settings = $this->mondialRelay->settings();
        $form = $this->formFactory->create(SettingsType::class, $settings);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($settings);
            $this->entityManager->flush();
            $session = $request->getSession();
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add('success', 'golden_market_mondial_relay.ui.saved');
            }

            return new RedirectResponse($this->urlGenerator->generate('golden_market_mondial_relay_admin_settings'));
        }

        return new Response($this->twig->render('@GoldenMarketSyliusMondialRelayPlugin/admin/settings.html.twig', [
            'form' => $form->createView(),
            'settings' => $settings,
        ]), $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK);
    }
}
