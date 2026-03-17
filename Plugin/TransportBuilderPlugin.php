<?php
/**
 * VendorName_CustomerGroupWelcome
 * Plugin: TransportBuilderPlugin  v1.1.0
 *
 * FINAL FIX — reads both our registry keys AND WholesaleApproval's intended group keys.
 * Priority order:
 *   1. customer->getGroupId() via GroupRepository  → actual DB group
 *   2. Registry: customer_intended_group_name       → set by WholesaleApproval observer
 *   3. Registry: customer_welcome_group_name        → set by our own observer
 *   4. Fallback: "General"
 */

declare(strict_types=1);

namespace VendorName\CustomerGroupWelcome\Plugin;

use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Registry;
use Psr\Log\LoggerInterface;

class TransportBuilderPlugin
{
    // WholesaleApproval module registry keys
    const WHOLESALE_REGISTRY_GROUP_NAME = 'customer_intended_group_name';
    const WHOLESALE_REGISTRY_GROUP_ID   = 'customer_intended_group_id';

    // Our own module registry keys
    const OWN_REGISTRY_GROUP_NAME = 'customer_welcome_group_name';
    const OWN_REGISTRY_GROUP_ID   = 'customer_welcome_group_id';

    private GroupRepositoryInterface $groupRepository;
    private Registry $registry;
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
     * BEFORE setTemplateVars — inject customer_group_name into vars.
     */
    public function beforeSetTemplateVars(
        TransportBuilder $subject,
        array $vars
    ): array {
        try {
            // Already injected — skip
            if (!empty($vars['customer_group_name'])) {
                return [$vars];
            }

            // No customer in vars — check registry directly
            if (!isset($vars['customer'])) {
                $groupName = $this->getGroupNameFromRegistry();
                if ($groupName) {
                    $vars['customer_group_name'] = $groupName;
                    $vars['customer_group_id']   = $this->getGroupIdFromRegistry();
                }
                return [$vars];
            }

            $customer = $vars['customer'];

            // Step 1: Try WholesaleApproval intended group (highest priority)
            // This has the ACTUAL selected group name before setGroupId() changed it
            $intendedName = $this->registry->registry(self::WHOLESALE_REGISTRY_GROUP_NAME);
            if (!empty($intendedName)) {
                $vars['customer_group_name'] = $intendedName;
                $vars['customer_group_id']   = $this->registry->registry(self::WHOLESALE_REGISTRY_GROUP_ID) ?? 0;
                $this->logger->info('CustomerGroupWelcome: Using WholesaleApproval intended group: ' . $intendedName);
                return [$vars];
            }

            // Step 2: Try getGroupId() from customer object
            $groupId = null;
            if (is_object($customer) && method_exists($customer, 'getGroupId')) {
                $gid = $customer->getGroupId();
                if ($gid !== null && (int)$gid > 0) {
                    $groupId = (int)$gid;
                }
            }

            if ($groupId !== null) {
                try {
                    $groupName = (string) $this->groupRepository->getById($groupId)->getCode();
                    $vars['customer_group_name'] = $groupName;
                    $vars['customer_group_id']   = $groupId;
                    $this->logger->info('CustomerGroupWelcome: Group from customer object: ' . $groupName);
                    return [$vars];
                } catch (\Exception $e) {
                    // fall through
                }
            }

            // Step 3: Registry fallback (our own observer)
            $groupName = $this->getGroupNameFromRegistry();
            if ($groupName) {
                $vars['customer_group_name'] = $groupName;
                $vars['customer_group_id']   = $this->getGroupIdFromRegistry();
                return [$vars];
            }

        } catch (\Exception $e) {
            $this->logger->error('CustomerGroupWelcome TransportBuilderPlugin: ' . $e->getMessage());
        }

        return [$vars];
    }

    private function getGroupNameFromRegistry(): ?string
    {
        return $this->registry->registry(self::OWN_REGISTRY_GROUP_NAME)
            ?? $this->registry->registry(self::WHOLESALE_REGISTRY_GROUP_NAME)
            ?? null;
    }

    private function getGroupIdFromRegistry(): int
    {
        return (int)(
            $this->registry->registry(self::OWN_REGISTRY_GROUP_ID)
            ?? $this->registry->registry(self::WHOLESALE_REGISTRY_GROUP_ID)
            ?? 0
        );
    }
}
