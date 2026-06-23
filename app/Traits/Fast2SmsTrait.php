<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

/**
 * Class SaveTenantID
 */
trait Fast2SmsTrait
{
    public function SendSms(
        $variables = [],
        $mobile,
        $type = "registration",
        $tenant = null
    ) {
        if (CheckOptionsExists("sms", $tenant)) {
            if ($type == "registration") {
                $fields = [
                    "sender_id" => config("services.fast2-sms.sender_id"),
                    "message" => "160776",
                    "variables_values" =>
                        $variables["name"] . "|" . $variables["patientid"],
                    "route" => "dlt",
                    "numbers" => $mobile,
                ];
            } elseif ($type == "opd") {
                $fields = [
                    "sender_id" => config("services.fast2-sms.sender_id"),
                    "message" => "161606",
                    "variables_values" =>
                        $variables["invoice"] .
                        "|" .
                        $variables["hospitalname"],
                    "route" => "dlt",
                    "numbers" => $mobile,
                ];
            }

            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL => "https://www.fast2sms.com/dev/bulkV2",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode($fields),
                CURLOPT_HTTPHEADER => [
                    "authorization:" . config("services.fast2-sms.api_key"),
                    "accept: */*",
                    "cache-control: no-cache",
                    "content-type: application/json",
                ],
            ]);

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                return $err;
            } else {
                return $response;
            }
        } else {
            return true;
        }
    }

    public function WhatsappMessage($variables = [], $mobile, $tenant = null)
    {
        if (!CheckOptionsExists("whatsapp", $tenant)) {
            return true;
        }
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://waba-v2.360dialog.io/messages",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS =>
                '{
            "messaging_product": "whatsapp",
                
            "to": "' .
                $mobile .
                '",
            
            "type": "template",
            "template": {
                "namespace": "bb246696_a8a1_4798_801c_dd5e26b2617f",
                "language": {
                "policy": "deterministic",
                "code": "en"
                },
                "name": "patient_registration_with_pdf",
                "components": [
                {
                "type" : "header",
                "parameters": [
                        {
                        "type": "document",
                        
                        "document": {
                                "link": "' .
                $variables["link"] .
                '",
                                "filename" : "registration.pdf"
                                } 
                        } 
                    ]
                },
                {
                "type" : "body",
                "parameters": [
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["name"] .
                '"
                },
                {
                    
                    "type": "text",
                "text": "' .
                $variables["patientid"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["email"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["login_link"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["hospital_name"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["address"] .
                '"
                },
                {
                    
                    "type": "text",
                "text": "' .
                $variables["hospital_phone"] .
                '"
                }
                ]
                }
                ]
            }
            }',
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "D360-API-KEY: 5zxM6fkyra2xFQb3qQd560X4AK",
            ],
        ]);

        $response = curl_exec($curl);

        curl_close($curl);
        return true;
    }

    public function WhatsappMessageOPD($variables = [], $mobile)
    {
        if (!CheckOptionsExists("whatsapp")) {
            return true;
        }
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://waba-v2.360dialog.io/messages",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS =>
                '{
            "messaging_product": "whatsapp",
                
            "to": "' .
                $mobile .
                '",
            
            "type": "template",
            "template": {
                "namespace": "bb246696_a8a1_4798_801c_dd5e26b2617f",
                "language": {
                "policy": "deterministic",
                "code": "en"
                },
                "name": "opd_visit_template_for_paitent",
              
               "components": [
                        {
                        "type" : "body",
                        "parameters": [
                        {
                            "type": "text",
                            "text": "' .
                $variables["name"] .
                '"
                        },
                        {
                            "type": "text",
                            "text": "' .
                $variables["hospital_name"] .
                '"
                        },
                        {
                            "type": "text",
                            "text": "' .
                $variables["doctor"] .
                '"
                        },
                        {
                            "type": "text",
                            "text": "' .
                $variables["date"] .
                '"
                        },
                            {
                            "type": "text",
                            "text": "' .
                $variables["time"] .
                '"
                        },
                        {
                            "type": "text",
                            "text": "' .
                $variables["address"] .
                '"
                        },
                        {
                            "type": "text",
                            "text":"' .
                $variables["hospital_phone"] .
                '"
                        },
                        {
                            "type": "text",
                            "text": "' .
                $variables["hospital_email"] .
                '"
                        }
                        ]
                    }]
            }
            }',
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "D360-API-KEY: 5zxM6fkyra2xFQb3qQd560X4AK",
            ],
        ]);

        $response = curl_exec($curl);

        curl_close($curl);

        return true;
    }

    public function WhatsappMessagePrescription($variables = [], $mobile)
    {
        if (!CheckOptionsExists("whatsapp")) {
            return true;
        }
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://waba-v2.360dialog.io/messages",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS =>
                '{
            "messaging_product": "whatsapp",
                
            "to": "' .
                $mobile .
                '",
            
            "type": "template",
            "template": {
                "namespace": "bb246696_a8a1_4798_801c_dd5e26b2617f",
                "language": {
                "policy": "deterministic",
                "code": "en"
                },
                "name": "prescription_report",
                "components": [
                {
                "type" : "header",
                "parameters": [
                        {
                        "type": "document",
                        
                        "document": {
                                "link": "' .
                $variables["link"] .
                '",
                                "filename" : "prescription.pdf"
                                } 
                        } 
                    ]
                },
                {
                "type" : "body",
                "parameters": [
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["name"] .
                '"
                },
                {
                    
                    "type": "text",
                "text": "' .
                $variables["doctor_name"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["specialist"] .
                '"
                },
                
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["hospital_name"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["address"] .
                '"
                },
                {
                    
                    "type": "text",
                "text": "' .
                $variables["hospital_phone"] .
                '"
                },
                {
                    
                    "type": "text",
                "text": "' .
                $variables["hospital_email"] .
                '"
                }
                ]
                }
                ]
            }
            }',
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "D360-API-KEY: 5zxM6fkyra2xFQb3qQd560X4AK",
            ],
        ]);

        $response = curl_exec($curl);

        curl_close($curl);
        return true;
    }

    public function SendRemainderOPD($variables = [], $mobile)
    {
        if (CheckOptionsExists("sms")) {
            $fields = [
                "sender_id" => config("services.fast2-sms.sender_id"),
                "message" => "163331",
                "variables_values" =>
                    $variables["doctor_name"] . "|" . $variables["date"],
                "route" => "dlt",
                "numbers" => $mobile,
            ];

            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL => "https://www.fast2sms.com/dev/bulkV2",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => json_encode($fields),
                CURLOPT_HTTPHEADER => [
                    "authorization:" . config("services.fast2-sms.api_key"),
                    "accept: */*",
                    "cache-control: no-cache",
                    "content-type: application/json",
                ],
            ]);

            $response = curl_exec($curl);
            $err = curl_error($curl);

            curl_close($curl);

            if ($err) {
                return $err;
            } else {
                return $response;
            }
        } else {
            return true;
        }
    }

    public function WhatsappMessageBilling($variables = [], $mobile)
    {
        if (!CheckOptionsExists("whatsapp")) {
            return true;
        }
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://waba-v2.360dialog.io/messages",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS =>
                '{
            "messaging_product": "whatsapp",
                
            "to": "' .
                $mobile .
                '",
            
            "type": "template",
            "template": {
                "namespace": "bb246696_a8a1_4798_801c_dd5e26b2617f",
                "language": {
                "policy": "deterministic",
                "code": "en"
                },
                "name": "all_billing_related_template",
                "components": [
                {
                "type" : "header",
                "parameters": [
                        {
                        "type": "document",
                        
                        "document": {
                                "link": "' .
                $variables["link"] .
                '",
                                "filename" : "invoice.pdf"
                                } 
                        } 
                    ]
                },
                {
                "type" : "body",
                "parameters": [
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["name"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["type"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["invoice_number"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["invoice_date"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["due_date"] .
                '"
                },

                 {
                    
                    "type": "text",
                    "text": "' .
                $variables["total_amount"] .
                '"
                },

                {
                    
                    "type": "text",
                    "text": "' .
                $variables["payment_type"] .
                '"
                },
               
                
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["hospital_name"] .
                '"
                },
                
                
                {
                    
                    "type": "text",
                "text": "' .
                $variables["hospital_email"] .
                '"
                },
                {
                    
                    "type": "text",
                "text": "' .
                $variables["hospital_phone"] .
                '"
                }
                ]
                }
                ]
            }
            }',
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "D360-API-KEY: 5zxM6fkyra2xFQb3qQd560X4AK",
            ],
        ]);

        $response = curl_exec($curl);

        curl_close($curl);
        return true;
    }
    public function WhatsappMessageBillingRefund($variables = [], $mobile)
    {
        if (!CheckOptionsExists("whatsapp")) {
            return true;
        }
        $curl = curl_init();

        $template =
            $variables["type"] == "refund"
                ? "amount_refund_invoice"
                : "amount_cancel_invoice";

        $file_name =
            $variables["type"] == "refund"
                ? "refundinvoice.pdf"
                : "cancelinvoice.pdf";

        curl_setopt_array($curl, [
            CURLOPT_URL => "https://waba-v2.360dialog.io/messages",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS =>
                '{
            "messaging_product": "whatsapp",
                
            "to": "' .
                $mobile .
                '",
            
            "type": "template",
            "template": {
                "namespace": "bb246696_a8a1_4798_801c_dd5e26b2617f",
                "language": {
                "policy": "deterministic",
                "code": "en"
                },
                "name": "' .
                $template .
                '",
                "components": [
                {
                "type" : "header",
                "parameters": [
                        {
                        "type": "document",
                        
                        "document": {
                                "link": "' .
                $variables["link"] .
                '",
                                "filename" : "' .
                $file_name .
                '"
                                } 
                        } 
                    ]
                },
                {
                "type" : "body",
                "parameters": [
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["name"] .
                '"
                },
                
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["invoice_number"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["invoice_date"] .
                '"
                },
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["services"] .
                '"
                },
                

                 {
                    
                    "type": "text",
                    "text": "' .
                $variables["total_amount"] .
                '"
                },

               
               
                
                {
                    
                    "type": "text",
                    "text": "' .
                $variables["hospital_name"] .
                '"
                },
                
                
                {
                    
                    "type": "text",
                "text": "' .
                $variables["hospital_email"] .
                '"
                },
                {
                    
                    "type": "text",
                "text": "' .
                $variables["hospital_phone"] .
                '"
                }
                ]
                }
                ]
            }
            }',
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "D360-API-KEY: 5zxM6fkyra2xFQb3qQd560X4AK",
            ],
        ]);

        $response = curl_exec($curl);

        curl_close($curl);
        return true;
    }
}
