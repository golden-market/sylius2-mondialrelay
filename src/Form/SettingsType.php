<?php

declare(strict_types=1);

namespace GoldenMarket\SyliusMondialRelayPlugin\Form;

use GoldenMarket\SyliusMondialRelayPlugin\Entity\Settings;
use Sylius\Component\Payment\Encryption\EncrypterInterface;
use Sylius\Component\Shipping\Repository\ShippingMethodRepositoryInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Contracts\Translation\TranslatorInterface;

final class SettingsType extends AbstractType
{
    private const PREFIX = 'golden_market_mondial_relay.form.';

    /** @param ShippingMethodRepositoryInterface<\Sylius\Component\Shipping\Model\ShippingMethodInterface> $shippingMethodRepository */
    public function __construct(
        #[Autowire(service: 'sylius.repository.shipping_method')]
        private readonly ShippingMethodRepositoryInterface $shippingMethodRepository,
        private readonly EncrypterInterface $encrypter,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $methods = [];
        foreach ($this->shippingMethodRepository->findAll() as $method) {
            $methods[sprintf('%s (%s)', $method->getName() ?? $method->getCode(), $method->getCode())] = (string) $method->getCode();
        }
        $text = static fn (string $name, int $max): array => [
            'label' => self::PREFIX . $name, 'required' => false, 'empty_data' => '', 'constraints' => [new Length(max: max(1, $max))],
        ];

        $builder
            ->add('shippingMethodCodes', ChoiceType::class, ['label' => self::PREFIX . 'shipping_methods', 'choices' => $methods, 'multiple' => true, 'expanded' => true, 'required' => false, 'choice_translation_domain' => false])
            ->add('brand', TextType::class, ['label' => self::PREFIX . 'brand', 'required' => false, 'empty_data' => '', 'constraints' => [new Regex(pattern: '/^[0-9A-Za-z]{2}[0-9A-Za-z ]{4,6}$/')]])
            ->add('newPrivateKey', PasswordType::class, ['label' => self::PREFIX . 'private_key', 'mapped' => false, 'required' => false, 'help' => self::PREFIX . 'secret_help'])
            ->add('apiLogin', TextType::class, $text('api_login', 255))
            ->add('newApiPassword', PasswordType::class, ['label' => self::PREFIX . 'api_password', 'mapped' => false, 'required' => false, 'help' => self::PREFIX . 'secret_help'])
            ->add('mode', ChoiceType::class, ['label' => self::PREFIX . 'mode', 'choices' => [self::PREFIX . 'sandbox' => Settings::SANDBOX, self::PREFIX . 'production' => Settings::PRODUCTION]])
            ->add('deliveryMode', ChoiceType::class, ['label' => self::PREFIX . 'delivery_mode', 'choices' => ['24R' => '24R', '24L (XL)' => '24L'], 'choice_translation_domain' => false])
            ->add('collectionMode', ChoiceType::class, ['label' => self::PREFIX . 'collection_mode', 'choices' => [self::PREFIX . 'collected' => 'CCC', self::PREFIX . 'dropped' => 'REL']])
            ->add('gramsPerWeightUnit', IntegerType::class, ['label' => self::PREFIX . 'grams_per_weight_unit', 'constraints' => [new Positive()]])
            ->add('senderName', TextType::class, $text('sender_name', 30))
            ->add('senderStreet', TextType::class, $text('sender_street', 40))
            ->add('senderPostcode', TextType::class, $text('sender_postcode', 10))
            ->add('senderCity', TextType::class, $text('sender_city', 30))
            ->add('senderCountry', CountryType::class, ['label' => self::PREFIX . 'sender_country'])
            ->add('senderPhone', TextType::class, $text('sender_phone', 20))
            ->add('senderEmail', EmailType::class, ['label' => self::PREFIX . 'sender_email', 'required' => false, 'empty_data' => '', 'constraints' => [new Email(), new Length(max: 70)]]);

        // A secret left empty is kept: it is never sent back to the browser.
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $settings = $event->getData();
            if (!$settings instanceof Settings) {
                return;
            }
            $key = $event->getForm()->get('newPrivateKey')->getData();
            if (is_string($key) && '' !== $key) {
                $settings->setPrivateKey($this->encrypter->encrypt($key));
            }
            $password = $event->getForm()->get('newApiPassword')->getData();
            if (is_string($password) && '' !== $password) {
                $settings->setApiPassword($this->encrypter->encrypt($password));
            }
            // A ticked method without the means to search would block every customer who picks it.
            if ([] !== $settings->getShippingMethodCodes() && !$settings->canSearch()) {
                $event->getForm()->addError(new FormError($this->translator->trans('golden_market_mondial_relay.form.search_needed', [], 'validators')));
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Settings::class]);
    }
}
