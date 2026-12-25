<?php
namespace verbb\concierge;

use verbb\concierge\base\PluginTrait;
use verbb\concierge\models\Settings;
use verbb\concierge\variables\ConciergeVariable;

use Craft;
use craft\base\Plugin;
use craft\commerce\elements\Order;
use craft\elements\User;
use craft\events\ModelEvent;
use craft\events\RegisterEmailMessagesEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\UserEvent;
use craft\helpers\UrlHelper;
use craft\services\SystemMessages;
use craft\services\Users;
use craft\web\twig\variables\CraftVariable;
use craft\web\UrlManager;

use yii\base\Event;

class Concierge extends Plugin
{
    // Properties
    // =========================================================================

    public bool $hasCpSettings = true;
    public string $schemaVersion = '1.0.0';

    private array $_registeredUserIds = [];
    private array $_guestCustomerIds = [];


    // Traits
    // =========================================================================

    use PluginTrait;


    // Public Methods
    // =========================================================================

    public function init(): void
    {
        parent::init();

        self::$plugin = $this;

        $this->_registerVariables();
        $this->_registerCraftEventListeners();
        $this->_registerEmailMessages();

        if (Craft::$app->getRequest()->getIsCpRequest()) {
            $this->_registerCpRoutes();
        }
    }

    public function getSettingsResponse(): mixed
    {
        return Craft::$app->getResponse()->redirect(UrlHelper::cpUrl('concierge/settings'));
    }


    // Protected Methods
    // =========================================================================

    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }


    // Private Methods
    // =========================================================================

    private function _registerCpRoutes(): void
    {
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_CP_URL_RULES, function(RegisterUrlRulesEvent $event) {
            $event->rules['concierge'] = 'concierge/plugin/settings';
            $event->rules['concierge/settings'] = 'concierge/plugin/settings';
        });
    }

    private function _registerVariables(): void
    {
        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, function(Event $event) {
            $event->sender->set('concierge', ConciergeVariable::class);
        });
    }

    private function _registerCraftEventListeners(): void
    {
        Event::on(User::class, User::EVENT_AFTER_SAVE, function(ModelEvent $event) {
            if ($this->getSettings()->getModeratorRegistrationEmailEnabled()) {
                if ($this->_isRegistration($event->sender, $event->isNew)) {
                    Concierge::$plugin->getService()->sendNewUserRegistrationEmail();
                }
            }
        });

        Event::on(Users::class, Users::EVENT_AFTER_ACTIVATE_USER, function(UserEvent $event) {
            if ($this->getSettings()->getAccountActivationEmailEnabled()) {
                Concierge::$plugin->getService()->sendActivatedUserEmail($event->user);
            }
        });

        if (Craft::$app->getPlugins()->isPluginInstalled('commerce') && Craft::$app->getPlugins()->isPluginEnabled('commerce')) {
            $this->_registerCommerceEventListeners();
        }
    }

    private function _registerCommerceEventListeners(): void
    {
        // Commerce registers a customer at checkout by updating the inactive user it already made for them, so compare
        // the user from before and after the order completes.
        Event::on(Order::class, Order::EVENT_BEFORE_COMPLETE_ORDER, function(Event $event) {
            $customer = $event->sender->getCustomer();

            if ($event->sender->registerUserOnOrderComplete && $customer && !$customer->getIsCredentialed()) {
                $this->_guestCustomerIds[$customer->id] = true;
            }
        });

        Event::on(Order::class, Order::EVENT_AFTER_COMPLETE_ORDER, function(Event $event) {
            $customerId = $event->sender->getCustomerId();

            if (!isset($this->_guestCustomerIds[$customerId]) || isset($this->_registeredUserIds[$customerId])) {
                return;
            }

            unset($this->_guestCustomerIds[$customerId]);

            if (!Craft::$app->getUsers()->getUserById($customerId)?->getIsCredentialed()) {
                return;
            }

            $this->_registeredUserIds[$customerId] = true;

            if ($this->getSettings()->getModeratorRegistrationEmailEnabled()) {
                Concierge::$plugin->getService()->sendNewUserRegistrationEmail();
            }
        });
    }

    private function _isRegistration(User $user, bool $isNew): bool
    {
        // Craft can save a user again while they're registering, such as to add their photo
        if (isset($this->_registeredUserIds[$user->id])) {
            return false;
        }

        $request = Craft::$app->getRequest();
        $isGuest = Craft::$app->getUser()->getIsGuest();

        if ($isNew) {
            // A signed-in person adding a user in the control panel isn't a registration
            $isRegistration = ($isGuest || !$request->getIsCpRequest()) && !$this->_isGuestCustomer($user);
        } else {
            // Craft reuses an inactive user with the same email, such as a guest customer, when someone registers.
            // Guests can only use this action to register, never to edit a user.
            $isRegistration = $isGuest &&
                Craft::$app->requestedAction?->getUniqueId() === 'users/save-user' &&
                $user->email === trim((string)$request->getBodyParam('email'));
        }

        if ($isRegistration) {
            $this->_registeredUserIds[$user->id] = true;
        }

        return $isRegistration;
    }

    /**
     * Commerce saves an inactive user as soon as a guest enters their email address, which isn't a registration.
     */
    private function _isGuestCustomer(User $user): bool
    {
        return !$user->getIsCredentialed() &&
            str_starts_with((string)Craft::$app->requestedAction?->getUniqueId(), 'commerce/');
    }

    private function _registerEmailMessages(): void
    {
        Event::on(SystemMessages::class, SystemMessages::EVENT_REGISTER_MESSAGES, function(RegisterEmailMessagesEvent $event) {
            $event->messages[] = [
                'key' => 'concierge_user_activated',
                'heading' => Craft::t('concierge', 'concierge_user_activated_heading'),
                'subject' => Craft::t('concierge', 'concierge_user_activated_subject'),
                'body' => Craft::t('concierge', 'concierge_user_activated_body'),
            ];

            $event->messages[] = [
                'key' => 'concierge_moderator_registration',
                'heading' => Craft::t('concierge', 'concierge_moderator_registration_heading'),
                'subject' => Craft::t('concierge', 'concierge_moderator_registration_subject'),
                'body' => Craft::t('concierge', 'concierge_moderator_registration_body'),
            ];
        });
    }
}
