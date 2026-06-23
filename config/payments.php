<?php

return [
    "paypal" => [
        "mode" => env("PAYPAL_MODE", "sandbox"),
        "client_id" => env("PAYPAL_CLIENT_ID"),
        "client_secret" => env("PAYPAL_SECRET"),

        "payment_action" => env("PAYPAL_PAYMENT_ACTION", "Sale"), // Can only be 'Sale', 'Authorization' or 'Order'
        "currency" => env("PAYPAL_CURRENCY", "USD"),
        "notify_url" => env("PAYPAL_NOTIFY_URL", ""), // Change this accordingly for your application.
        "locale" => env("PAYPAL_LOCALE", "en_US"),
        // force gateway language  i.e. it_IT, es_ES, en_US ... (for express checkout only)
        "validate_ssl" => env("PAYPAL_VALIDATE_SSL", true), // Validate SSL when creating api client.
    ],

    "razorpay" => [
        "key" =>
            config("app.env") != "local"
                ? env("RAZOR_KEY")
                : env("RAZOR_KEY_DEV"),
        "secret" =>
            config("app.env") != "local"
                ? env("RAZOR_SECRET")
                : env("RAZOR_SECRET_DEV"),
    ],

    // for ccavenue accesstokn and keys

    "ccAvenue" => [
        "merchant_id" => "2940180",
    ],

    "ccLocal" => [
        "working_key" => "6338093F31C980D5CD06A0661BAD5C37",
        "access_code" => "AVHU05KL42CE97UHEC",
    ],

    "ccOPDdev" => [
        "working_key" => "C611AF3CC711518C4083C621CA3D6FEB",
        "access_code" => "AVAO05LA44AI20OAIA",
    ],

    "ccOPDprod" => [
        "working_key" => "DCB4F7A06CAA83C1CB4766A290E7F1B5",
        "access_code" => "AVKX47LA40AP45XKPA",
    ],
];
