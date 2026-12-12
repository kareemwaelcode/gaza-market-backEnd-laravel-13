<?php

/*
|--------------------------------------------------------------------------
| خدمات المتاجر المتاحة للعرض العام (dashboard_amenities)
|--------------------------------------------------------------------------
|
| variant (store_categories.store_category_variant_key) => مفاتيح الخدمات التي تظهر للزبون.
| مرآة لـ services المعرّفة لكل نوع في public/gazaMarket/js/store-type-config.js،
| ويتحقق StoreTypeConfigParityTest من التطابق. المحل بلا تصنيف يُعامل كـ general.
| أي مفتاح محفوظ للمحل خارج قائمة نوعه لا يظهر في صفحته.
|
*/

return [
    'general' => ['installation', 'card_payment', 'warranty', 'gift_wrap', 'exchange_return'],
    'grocery' => ['delivery', 'wholesale', 'cash_payment', 'card_payment'],
    'produce' => ['delivery', 'wholesale', 'cash_payment', 'card_payment'],
    'butcher' => ['delivery', 'wholesale', 'cash_payment', 'card_payment'],
    'fish' => ['delivery', 'wholesale', 'cash_payment', 'card_payment'],
    'bakery' => ['delivery', 'custom_order', 'wholesale', 'cash_payment', 'card_payment'],
    'sweets' => ['delivery', 'custom_order', 'gift_wrap', 'wholesale', 'cash_payment', 'card_payment'],
    'spices' => ['delivery', 'wholesale', 'cash_payment', 'card_payment'],
    'menswear' => ['size_exchange', 'alteration', 'exchange_return', 'cash_payment', 'card_payment'],
    'womenswear' => ['size_exchange', 'alteration', 'exchange_return', 'cash_payment', 'card_payment'],
    'kidswear' => ['size_exchange', 'alteration', 'exchange_return', 'cash_payment', 'card_payment'],
    'shoes' => ['size_exchange', 'exchange_return', 'warranty', 'cash_payment', 'card_payment'],
    'accessories' => ['cash_payment', 'card_payment', 'gift_wrap', 'warranty', 'exchange_return'],
    'tailoring' => ['fitting', 'home_measurement', 'fabric_supply', 'urgent_service', 'delivery', 'cash_payment', 'card_payment'],
    'pharmacy' => ['night_duty', 'prescription_order', 'health_check', 'injections', 'cash_payment', 'card_payment'],
    'medical' => ['installation', 'device_rental', 'device_maintenance', 'warranty', 'exchange_return', 'cash_payment', 'card_payment'],
    'optics' => ['eye_exam', 'lens_fitting', 'glasses_repair', 'warranty', 'exchange_return', 'cash_payment', 'card_payment'],
    'furniture' => ['furniture_assembly', 'custom_order', 'warranty', 'exchange_return', 'installments', 'cash_payment', 'card_payment'],
    'furnishings' => ['home_measurement', 'custom_order', 'installation', 'exchange_return', 'cash_payment', 'card_payment'],
    'household' => ['bridal_sets', 'gift_wrap', 'warranty', 'exchange_return', 'wholesale', 'cash_payment', 'card_payment'],
    'appliances' => ['installation', 'warranty', 'after_sales', 'exchange_return', 'installments', 'bridal_sets', 'cash_payment', 'card_payment'],
    'cleaning' => ['refill', 'wholesale', 'cash_payment', 'card_payment'],
    'plumbing' => ['installation', 'technical_consultation', 'warranty', 'exchange_return', 'wholesale', 'cash_payment', 'card_payment'],
    'clinic' => ['consultation', 'lab_tests', 'xray', 'vaccinations', 'cash_payment', 'card_payment'],
    'mobile' => ['warranty', 'exchange_return', 'installments', 'delivery', 'cash_payment', 'card_payment'],
    'computers' => ['warranty', 'after_sales', 'exchange_return', 'installments', 'delivery', 'cash_payment', 'card_payment'],
    'electronics' => ['warranty', 'installation', 'after_sales', 'exchange_return', 'installments', 'delivery', 'cash_payment', 'card_payment'],
    'solar' => ['installation', 'technical_consultation', 'warranty', 'installments', 'delivery', 'cash_payment', 'card_payment'],
    'repair' => ['urgent_service', 'delivery', 'cash_payment', 'card_payment'],
    'buildingmat' => ['delivery', 'wholesale', 'technical_consultation', 'cash_payment', 'card_payment'],
    'ironalu' => ['delivery', 'wholesale', 'technical_consultation', 'cash_payment', 'card_payment'],
    'paintsdecor' => ['color_mixing', 'delivery', 'technical_consultation', 'cash_payment', 'card_payment'],
    'wood' => ['cut_to_size', 'delivery', 'wholesale', 'cash_payment', 'card_payment'],
    'tiles' => ['quantity_calc', 'delivery', 'technical_consultation', 'cash_payment', 'card_payment'],
    'stationery' => ['printing_copying', 'delivery', 'wholesale', 'gift_wrap', 'cash_payment', 'card_payment'],
    'toys' => ['gift_wrap', 'exchange_return', 'delivery', 'cash_payment', 'card_payment'],
    'artsupplies' => ['delivery', 'wholesale', 'exchange_return', 'cash_payment', 'card_payment'],
    'salonmen' => ['home_visit', 'cash_payment', 'card_payment'],
    'salonwomen' => ['home_visit', 'cash_payment', 'card_payment'],
    'laundry' => ['delivery', 'urgent_service', 'cash_payment', 'card_payment'],
    'photography' => ['outdoor_shoot', 'photo_printing', 'urgent_service', 'cash_payment', 'card_payment'],
    'autoparts' => ['installation', 'warranty', 'exchange_return', 'delivery', 'cash_payment', 'card_payment'],
    'garage' => ['free_inspection', 'towing', 'warranty', 'cash_payment', 'card_payment'],
    'tires' => ['tire_fitting', 'warranty', 'delivery', 'cash_payment', 'card_payment'],
    'vet' => ['emergency_24h', 'home_visit', 'vaccinations', 'cash_payment', 'card_payment'],
    'feed' => ['delivery', 'wholesale', 'cash_payment', 'card_payment'],
    'agritools' => ['installation', 'warranty', 'after_sales', 'delivery', 'installments', 'cash_payment', 'card_payment'],
];