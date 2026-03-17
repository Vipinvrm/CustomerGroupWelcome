# VendorName_CustomerGroupWelcome — Magento 2 Module

## Kya karta hai yeh module?
Customer registration ke baad jo **Welcome Email** jaati hai,
us mein customer ka **Customer Group Name** bhi automatically include ho jaata hai.

### Email mein dikhta hai:
- Customer ka naam, email
- **Customer Group Name** (highlighted box mein — e.g. "Wholesale", "Retailer", "General")
- Account details table
- My Account button

---

## Directory Structure

```
app/code/VendorName/CustomerGroupWelcome/
├── registration.php
├── composer.json
├── etc/
│   ├── module.xml
│   ├── di.xml
│   ├── events.xml
│   ├── email_templates.xml
│   └── config.xml
├── Plugin/
│   ├── CustomerEmailNotificationPlugin.php   ← Welcome email ke before group inject karta hai
│   └── TransportBuilderPlugin.php            ← Template vars mein group add karta hai
├── Observer/
│   └── CustomerRegisterSuccess.php           ← Register event par group registry mein store karta hai
├── view/frontend/email/
│   └── welcome_with_group.html               ← Custom email template
└── i18n/
    └── en_US.csv
```

---

## Installation Steps

### Step 1: Files Copy Karo

```bash
cp -r VendorName/CustomerGroupWelcome \
      /var/www/html/magento2/app/code/VendorName/CustomerGroupWelcome
```

### Step 2: Module Enable Karo

```bash
cd /var/www/html/magento2

php bin/magento module:enable VendorName_CustomerGroupWelcome

php bin/magento setup:upgrade

php bin/magento setup:di:compile

php bin/magento cache:flush
```

### Step 3: Production mode mein (optional)

```bash
php bin/magento setup:static-content:deploy -f
```

---

## Email Template Admin Panel se Change Karna (Optional)

Agar aap Admin Panel se template customize karna chahte ho:

1. **Admin → Marketing → Communications → Email Templates**
2. **Add New Template** → Load Default Template
3. Template select karo: **"Customer Welcome (with Group Name)"**
4. Customize karo aur save karo
5. **Stores → Configuration → Customers → Customer Configuration**
   → **Create New Account Options → Default Welcome Email** mein apna template select karo

---

## Template Variables

In variables ko email HTML template mein use kar sakte ho:

| Variable                  | Description                        |
|---------------------------|------------------------------------|
| `{{var customer.firstname}}` | Customer ka first name          |
| `{{var customer.lastname}}`  | Customer ka last name           |
| `{{var customer.email}}`     | Customer ka email address       |
| `{{var customer_group_name}}` | **Customer Group Name** ✅     |
| `{{var customer_group_id}}`   | Customer Group ID               |
| `{{var store.frontend_name}}` | Store ka naam                  |
| `{{var store_url}}`           | Store URL                      |

---

## How it Works (Technical)

1. **Observer** (`CustomerRegisterSuccess`) — `customer_register_success` event par fire hota hai aur group name ko Magento Registry mein store karta hai.

2. **Plugin 1** (`CustomerEmailNotificationPlugin`) — `EmailNotification::newAccount()` se pehle run hota hai, customer object mein group data set karta hai.

3. **Plugin 2** (`TransportBuilderPlugin`) — `TransportBuilder::setTemplateVars()` ke baad run hota hai aur `customer_group_name` + `customer_group_id` ko template variables mein inject karta hai.

4. **config.xml** — Default welcome email template ko automatically override karta hai.

---

## Troubleshooting

**Email nahi aa rahi?**
```bash
php bin/magento setup:di:compile
php bin/magento cache:flush
```

**Group name nahi dikh raha?**
- Check karo `var/log/system.log` aur `var/log/exception.log`
- Confirm karo `php bin/magento module:status VendorName_CustomerGroupWelcome`

**Template nahi dikh raha Admin mein?**
```bash
php bin/magento cache:clean config
```

---

## Compatibility
- Magento 2.3.x, 2.4.x (Open Source & Commerce)
- PHP 7.4+, 8.1+
