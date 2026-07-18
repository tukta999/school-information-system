<?php

return [

    'required' => 'กรุณากรอก :attribute',
    'email' => ':attribute ต้องเป็นอีเมลที่ถูกต้อง',
    'string' => ':attribute ต้องเป็นข้อความ',
    'max' => [
        'string' => ':attribute ต้องไม่เกิน :max ตัวอักษร',
    ],
    'min' => [
        'string' => ':attribute ต้องมีอย่างน้อย :min ตัวอักษร',
    ],

    'attributes' => [
        'email' => 'อีเมล',
        'password' => 'รหัสผ่าน',
    ],

];
