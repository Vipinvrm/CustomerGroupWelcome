<?php
/**
 * VendorName_CustomerGroupWelcome
 * Observer: CustomerRegisterSuccess — v2.0 FINAL
 *
 * CRITICAL FIX:
 * Pehle hamare observer mein customer->getGroupId() se group_id lete the.
 * WholesaleApproval observer ne pehle hi setGroupId(1=General) kar diya hota tha.
 * Isliye hamare observer ko hamesha "General" milta tha aur woh registry overwrite karta tha.
 *
 * NEW APPROACH:
 * - Agar registry mein already group set hai (WholesaleApproval ne set kiya) → SKIP
 * - Agar registry empty hai → request param se lo, phir customer object se lo
 */

declare(strict_types=1);

namespace VendorName\CustomerGroupWelcome\Observer;

use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Registry;
use Psr\Log\LoggerInterface;

class CustomerRegisterSuccess implements ObserverInterface
{
    public const REGISTRY_KEY_GROUP_NAME = 'customer_welcome_group_name';
    public const REGISTRY_KEY_GROUP_ID   = 'customer_welcome_group_id';

    private GroupRepositoryInterface $groupRepository;
    private Registry                 $registry;
    private RequestInterface         $request;
    private LoggerInterface          $logger;

    public function __construct(
        GroupRepositoryInterface $groupRepository,
        Registry                 $registry,
        RequestInterface         $request,
        LoggerInterface          $logger
    ) {
        $this->groupRepository = $groupRepository;
        $this->registry        = $registry;
        $this->request         = $request;
        $this->logger          = $logger;
    }

    public function execute(Observer $observer): void
    {
        try {
            // KEY FIX: WholesaleApproval ne already registry set kar di hai to SKIP karo
            // WholesaleApproval ka observer pehle fire hota hai aur "Wholesale" set karta hai
            // Agar hum yahan getGroupId() se padhein to "General" milega (wo change kar chuka hota hai)
            if ($this->registry->registry(self::REGISTRY_KEY_GROUP_NAME) !== null) {
                return; // Already set — don't overwrite
            }

            // Registry empty hai — khud set karo
            // Priority 1: Request param (user ne jo select kiya)
            $groupId = (int) $this->request->getParam('customer_group_id');

            // Priority 2: Customer object se lo
            if ($groupId === 0) {
                $customer = $observer->getEvent()->getCustomer();
                if ($customer && method_exists($customer, 'getGroupId')) {
                    $groupId = (int) $customer->getGroupId();
                }
            }

            if ($groupId === 0) {
                return;
            }

            $groupName = (string) $this->groupRepository->getById($groupId)->getCode();

            $this->registry->register(self::REGISTRY_KEY_GROUP_NAME, $groupName);
            $this->registry->register(self::REGISTRY_KEY_GROUP_ID,   $groupId);

            $this->logger->info('CustomerGroupWelcome: Set group "' . $groupName . '" id=' . $groupId);

        } catch (\Exception $e) {
            $this->logger->error('CustomerGroupWelcome Observer: ' . $e->getMessage());
        }
    }
}
