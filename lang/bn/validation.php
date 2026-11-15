<?php

return [
    'required' => ':attribute দিতে হবে।',
    'string' => ':attribute লেখা হতে হবে।',
    'numeric' => ':attribute সংখ্যা হতে হবে।',
    'integer' => ':attribute পূর্ণসংখ্যা হতে হবে।',
    'boolean' => ':attribute সঠিক নয়।',
    'min' => ['numeric' => ':attribute কমপক্ষে :min হতে হবে।', 'string' => ':attribute কমপক্ষে :min অক্ষরের হতে হবে।', 'file' => ':attribute কমপক্ষে :min KB হতে হবে।'],
    'max' => ['numeric' => ':attribute সর্বোচ্চ :max হতে পারে।', 'string' => ':attribute সর্বোচ্চ :max অক্ষরের হতে পারে।', 'file' => ':attribute সর্বোচ্চ :max KB হতে পারে।'],
    'image' => ':attribute একটি ছবি হতে হবে।',
    'mimes' => ':attribute এর ধরন হতে হবে: :values।',
    'in' => ':attribute সঠিক নয়।',
    'unique' => 'এই :attribute আগেই ব্যবহৃত হয়েছে।',
    'same' => ':attribute মেলেনি।',
    'decimal' => ':attribute সঠিক টাকার পরিমাণ হতে হবে।',
    'attributes' => [
        'name' => 'নাম', 'phone' => 'মোবাইল নম্বর', 'pin' => 'পিন', 'pin_confirmation' => 'পিন',
        'reason' => 'কারণ', 'logo' => 'লোগো', 'avatar' => 'ছবি', 'match_fee' => 'ম্যাচ ফি', 'day_fee' => 'ডেইলী ফি', 'last_point' => 'লাস্ট পয়েন্ট', 'points_per_game' => 'গেমের পয়েন্ট',
        'brand_name' => 'অ্যাপের নাম', 'brand_name_bn' => 'বাংলা নাম',
    ],
];
