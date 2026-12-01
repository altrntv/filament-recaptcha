<?php

use Altrntv\FilamentRecaptcha\Tests\PanelTestCase;
use Altrntv\FilamentRecaptcha\Tests\TestCase;

uses(TestCase::class)->in('Unit');

pest()->extend(PanelTestCase::class)->in('Feature', 'Browser');
