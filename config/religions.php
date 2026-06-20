<?php

$priority = [
    'Christianity',
    'Islam',
    'Freethinker',
    'African Tradition',
];

$others = [
    'Agnosticism',
    'Animism',
    'Atheism',
    'Baháʼí Faith',
    'Buddhism',
    'Chinese Traditional Religion',
    'Confucianism',
    'Druze',
    'Hinduism',
    'Jainism',
    'Judaism',
    'Mandaeism',
    'Native American Religions',
    'Neo-Paganism',
    'New Age',
    'Rastafari',
    'Santería',
    'Scientology',
    'Shinto',
    'Sikhism',
    'Spiritism',
    'Taoism',
    'Tenrikyo',
    'Unitarian Universalism',
    'Vodou',
    'Wicca',
    'Yazidism',
    'Zoroastrianism',
    'Other',
];

return array_values(array_unique(array_merge($priority, $others)));
