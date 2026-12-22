<?php

/*
|--------------------------------------------------------------------------
| تسميات القوائم المنسدلة (العربية)
|--------------------------------------------------------------------------
| تُستخدم من app/Enums/*.php و app/Models/Order.php و app/Models/Employee.php
| عبر __('enums.<group>.<value>')، ومن فلاتر طلبات البيع وقائمة طريقة الدفع
| في صفحة المصروفات. المفاتيح هي قيم قاعدة البيانات بحروف صغيرة.
|
| المصطلحات مأخوذة من نفس مفردات lang/ar/app.php و finance و hr كي تبقى
| التسميات موحّدة عبر الشاشات.
*/

return [

    'order_status' => [
        'pending' => 'قيد الانتظار',
        'confirmed' => 'تم التأكيد',
        'processing' => 'قيد التجهيز',
        'shipped' => 'تم الشحن',
        'delivered' => 'تم التوصيل',
        'cancelled' => 'ملغي',
    ],

    'payment_status' => [
        'paid' => 'تم الدفع',
        'pending' => 'قيد الانتظار',
        'partially_paid' => 'مدفوع جزئياً',
        'refunded' => 'مسترجع',
        'failed' => 'فشل الدفع',
    ],

    'payment_method' => [
        'bank_transfer' => 'تحويل بنكي',
        'cash' => 'نقدي',
        'cheque' => 'شيك',
        'mada' => 'مدى',
        'corporate_card' => 'بطاقة الشركة',
        'petty_cash' => 'العهدة النقدية',
        'online_gateway' => 'بوابة دفع إلكترونية',
    ],

    'qc_verdict' => [
        'pending' => 'قيد الفحص',
        'passed' => 'مطابق',
        'failed' => 'غير مطابق',
        'conditional_pass' => 'مطابق بشروط',
    ],

    'storage_condition' => [
        'ambient_15_25c' => 'حرارة الغرفة (15-25°م)',
        'cold_2_8c' => 'مبرد (2-8°م)',
        'frozen_minus_20c' => 'مجمد (-20°م)',
        'controlled_humidity' => 'رطوبة محكومة',
    ],

    'supplier_type' => [
        'ingredient_supplier' => 'مورد مواد فعالة',
        'packaging_vendor' => 'مورد تغليف',
        'lab_service' => 'مختبر خدمات',
        'logistics' => 'شريك لوجستي',
    ],

    'goods_receipt_status' => [
        'draft' => 'مسودة',
        'received' => 'تم الاستلام',
        'cancelled' => 'ملغي',
    ],

    'raw_material_category' => [
        'active_ingredient' => 'مادة فعالة',
        'excipient' => 'مادة حاملة (سواغ)',
        'packaging' => 'تغليف أولي',
        'solvent' => 'مذيب',
        'flavoring' => 'منكهات',
    ],

    'unit_of_measure' => [
        'kg' => 'كجم',
        'g' => 'جم',
        'mg' => 'مجم',
        'l' => 'لتر',
        'ml' => 'مل',
        'pcs' => 'قطعة',
    ],

    'purchase_return_status' => [
        'draft' => 'مسودة',
        'pending_approval' => 'بانتظار الموافقة',
        'approved' => 'معتمد',
        'rejected' => 'مرفوض',
        'cancelled' => 'ملغي',
    ],

    'raw_material_movement_type' => [
        'receipt' => 'استلام',
        'qc_sampling' => 'سحب عينة فحص',
        'production_dispense' => 'صرف للتصنيع',
        'transfer' => 'تحويل',
        'adjustment' => 'تسوية',
        'scrap' => 'تالف',
        'return_to_vendor' => 'إرجاع للمورد',
    ],

    'purchase_order_status' => [
        'draft' => 'مسودة',
        'submitted' => 'مُرسل',
        'confirmed' => 'مؤكد',
        'partially_received' => 'مستلم جزئياً',
        'received' => 'مستلم بالكامل',
        'cancelled' => 'ملغي',
    ],

    'raw_material_batch_status' => [
        'quarantine' => 'قيد الحجر',
        'approved' => 'معتمد',
        'rejected' => 'مرفوض',
        'retest_required' => 'يحتاج إعادة فحص',
        'expired' => 'منتهي الصلاحية',
        'exhausted' => 'مستهلك',
    ],

    'work_order_status' => [
        'draft' => 'مسودة',
        'scheduled' => 'مجدول',
        'dispensing' => 'قيد الصرف',
        'in_production' => 'قيد الإنتاج',
        'qc_review' => 'مراجعة الجودة',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغي',
    ],

    'employment_type' => [
        'full_time' => 'دوام كامل',
        'part_time' => 'دوام جزئي',
        'contract' => 'عقد محدد المدة',
        'freelancer' => 'مستقل',
        'intern' => 'متدرب',
        'temporary' => 'مؤقت',
    ],

    'employment_status' => [
        'active' => 'نشط',
        'probation' => 'تحت التجربة',
        'on_leave' => 'في إجازة',
        'suspended' => 'موقوف',
        'resigned' => 'مستقيل',
        'terminated' => 'منتهي الخدمة',
        'retired' => 'متقاعد',
    ],

];
