<?php
/**
 * VendorName_CustomerGroupWelcome
 *
 * Plugin: CustomerEmailNotificationPlugin  v1.0.3
 *
 * Uses AROUND plugin on newAccount() to:
 * 1. Resolve group name BEFORE the email is sent
 * 2. Temporarily inject group data into the customer object so that
 *    TransportBuilderPlugin can reliably read it via getGroupId()
 *
 * ?string params fix retained for Dotdigital compatibility.
 */

declare(strict_types=1);

namespace VendorName\CustomerGroupWelcome\Plugin;

use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Customer\Model\EmailNotification;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Registry;
use Psr\Log\LoggerInterface;
use VendorName\CustomerGroupWelcome\Observer\CustomerRegisterSuccess;

class CustomerEmailNotificationPlugin
{
    /** @var GroupRepositoryInterface */
    private GroupRepositoryInterface $groupRepository;

    /** @var Registry */
    private Registry $registry;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    public function __construct(
        GroupRepositoryInterface $groupRepository,
        Registry $registry,
        LoggerInterface $logger
    ) {
        $this->groupRepository = $groupRepository;
        $this->registry        = $registry;
        $this->logger          = $logger;
    }

    /**
     * Around newAccount — ensure registry has group data before email dispatch.
     *
     * @param EmailNotification  $subject
     * @param callable           $proceed
     * @param mixed              $customer
     * @param string|null        $type
     * @param string|null        $backUrl
     * @param mixed              $storeId
     * @param string|null        $sendemailStoreId
     * @return mixed
     */
    public function aroundNewAccount(
        EmailNotification $subject,
        callable $proceed,
        $customer,
        ?string $type = EmailNotification::NEW_ACCOUNT_EMAIL_REGISTERED,
        ?string $backUrl = '',
        $storeId = null,
        $sendemailStoreId = null
    ) {
        // Normalize nulls (Dotdigital passes null through interceptor chain)
        $type    = $type    ?? EmailNotification::NEW_ACCOUNT_EMAIL_REGISTERED;
        $backUrl = $backUrl ?? '';

        try {
            $groupId = null;
            if (is_object($customer) && method_exists($customer, 'getGroupId')) {
                $groupId = (int) $customer->getGroupId();
            }

            if ($groupId !== null) {
                $groupName = $this->resolveGroupName($groupId);

                // Ensure registry is populated BEFORE $proceed() calls TransportBuilder
                if (!$this->registry->registry(CustomerRegisterSuccess::REGISTRY_KEY_GROUP_NAME)) {
                    $this->registry->register(CustomerRegisterSuccess::REGISTRY_KEY_GROUP_NAME, $groupName);
                }
                if (!$this->registry->registry(CustomerRegisterSuccess::REGISTRY_KEY_GROUP_ID)) {
                    $this->registry->register(CustomerRegisterSuccess::REGISTRY_KEY_GROUP_ID, $groupId);
                }
            }
        } catch (\Exception $e) {
            $this->logger->error('CustomerGroupWelcome aroundNewAccount: ' . $e->getMessage());
        }

        return $proceed($customer, $type, $backUrl, $storeId, $sendemailStoreId);
    }

    /**
     * @param int $groupId
     * @return string
     */
    private function resolveGroupName(int $groupId): string
    {
        try {
            return (string) $this->groupRepository->getById($groupId)->getCode();
        } catch (NoSuchEntityException | LocalizedException $e) {
            $this->logger->warning(
                'CustomerGroupWelcome: Cannot load group id=' . $groupId . ' — ' . $e->getMessage()
            );
        }
        return (string) __('General');
    }
}
