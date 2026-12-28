<?php

return [
    'SA' => [
        'name' => 'Saudi Arabia', 'currency' => 'SAR', 'financial_year_start' => '01-01',
        'tax_id_label' => 'VAT Registration No.', 'tax_no_label' => 'Tax Registration No.',
        'business_id_label' => 'CR Number', 'tax_rate_label' => 'VAT Rate %',
        'tax_mode' => 'vat', 'tax_components' => [['key'=>'vat','label'=>'VAT %']],
        'bank_code_label' => 'SWIFT Code', 'bank_account_label' => 'IBAN / Account No.',
    ],
    'AE' => [
        'name' => 'UAE', 'currency' => 'AED', 'financial_year_start' => '01-01',
        'tax_id_label' => 'TRN (VAT)', 'tax_no_label' => 'Tax Registration No.',
        'business_id_label' => 'Trade License No.', 'tax_rate_label' => 'VAT Rate %',
        'tax_mode' => 'vat', 'tax_components' => [['key'=>'vat','label'=>'VAT %']],
        'bank_code_label' => 'SWIFT Code', 'bank_account_label' => 'IBAN / Account No.',
    ],
    'IN' => [
        'name' => 'India', 'currency' => 'INR', 'financial_year_start' => '01-04',
        'tax_id_label' => 'GSTIN', 'tax_no_label' => 'PAN / Tax No.',
        'business_id_label' => 'CIN / Business Reg. No.', 'tax_rate_label' => 'GST Rate %',
        'tax_mode' => 'gst', 'tax_components' => [['key'=>'cgst','label'=>'CGST %'],['key'=>'sgst','label'=>'SGST %']],
        'bank_code_label' => 'IFSC Code', 'bank_account_label' => 'Account No.',
    ],
    'PK' => [
        'name' => 'Pakistan', 'currency' => 'PKR', 'financial_year_start' => '01-07',
        'tax_id_label' => 'NTN / STRN', 'tax_no_label' => 'Tax Registration No.',
        'business_id_label' => 'Business Reg. No.', 'tax_rate_label' => 'Tax Rate %',
        'tax_mode' => 'vat', 'tax_components' => [['key'=>'vat','label'=>'Tax %']],
        'bank_code_label' => 'IBAN / SWIFT', 'bank_account_label' => 'Account No.',
    ],
    'US' => [
        'name' => 'United States', 'currency' => 'USD', 'financial_year_start' => '01-01',
        'tax_id_label' => 'Sales Tax ID', 'tax_no_label' => 'EIN / Tax ID',
        'business_id_label' => 'Business Reg. No.', 'tax_rate_label' => 'Sales Tax %',
        'tax_mode' => 'vat', 'tax_components' => [['key'=>'vat','label'=>'Tax %']],
        'bank_code_label' => 'Routing / SWIFT', 'bank_account_label' => 'Account No.',
    ],
    'GB' => [
        'name' => 'United Kingdom', 'currency' => 'GBP', 'financial_year_start' => '06-04',
        'tax_id_label' => 'VAT Number', 'tax_no_label' => 'UTR / Tax Ref.',
        'business_id_label' => 'Company Reg. No.', 'tax_rate_label' => 'VAT Rate %',
        'tax_mode' => 'vat', 'tax_components' => [['key'=>'vat','label'=>'VAT %']],
        'bank_code_label' => 'Sort Code / SWIFT', 'bank_account_label' => 'IBAN / Account No.',
    ],
    'OTHER' => [
        'name' => 'Other / Global', 'currency' => 'USD', 'financial_year_start' => '01-01',
        'tax_id_label' => 'VAT / Tax ID', 'tax_no_label' => 'Tax Registration No.',
        'business_id_label' => 'Business Registration No.', 'tax_rate_label' => 'Tax Rate %',
        'tax_mode' => 'vat', 'tax_components' => [['key'=>'vat','label'=>'Tax %']],
        'bank_code_label' => 'SWIFT / Bank Code', 'bank_account_label' => 'IBAN / Account No.',
    ],
];
