<?php

declare(strict_types=1);

namespace wink\craftplugin\tests\integration;

use Codeception\Test\Unit;
use Craft;
use IntegrationTester;
use wink\craftplugin\fields\WinkLayoutField;
use yii\db\Schema;

/**
 * Integration tests for WinkLayoutField.
 *
 * These tests require a bootstrapped Craft application (provided by Codeception's
 * Craft module or a custom bootstrap file). They exercise the field's content
 * column type, value normalisation, and validation rules.
 */
class WinkFieldTest extends Unit
{
    protected IntegrationTester $tester;

    // -------------------------------------------------------------------------
    // Static metadata
    // -------------------------------------------------------------------------

    public function testDisplayNameIsCorrect(): void
    {
        $this->assertSame('Wink Layout', WinkLayoutField::displayName());
    }

    public function testIconIsNotEmpty(): void
    {
        $this->assertNotEmpty(WinkLayoutField::icon());
    }

    // -------------------------------------------------------------------------
    // Content column type
    // -------------------------------------------------------------------------

    public function testGetContentColumnTypeReturnsString(): void
    {
        $field = new WinkLayoutField();

        $this->assertSame(Schema::TYPE_STRING, $field->getContentColumnType());
    }

    // -------------------------------------------------------------------------
    // normalizeValue()
    // -------------------------------------------------------------------------

    public function testNormalizeValueReturnsNullForNull(): void
    {
        $field = new WinkLayoutField();

        $this->assertNull($field->normalizeValue(null, null));
    }

    public function testNormalizeValueReturnsNullForEmptyString(): void
    {
        $field = new WinkLayoutField();

        $this->assertNull($field->normalizeValue('', null));
    }

    public function testNormalizeValueCastsToString(): void
    {
        $field = new WinkLayoutField();

        $this->assertSame('GRID', $field->normalizeValue('GRID', null));
    }

    public function testNormalizeValueConvertsNumericToString(): void
    {
        $field = new WinkLayoutField();

        $this->assertSame('42', $field->normalizeValue(42, null));
    }

    // -------------------------------------------------------------------------
    // getElementValidationRules()
    // -------------------------------------------------------------------------

    public function testGetElementValidationRulesReturnsArray(): void
    {
        $field = new WinkLayoutField();
        $rules = $field->getElementValidationRules();

        $this->assertIsArray($rules);
        $this->assertNotEmpty($rules);
    }

    public function testElementValidationRulesIncludeStringValidator(): void
    {
        $field = new WinkLayoutField();
        $rules = $field->getElementValidationRules();

        $hasStringRule = false;
        foreach ($rules as $rule) {
            if (is_array($rule) && in_array('string', $rule, true)) {
                $hasStringRule = true;
                break;
            }
        }

        $this->assertTrue($hasStringRule, 'Expected a "string" validation rule in getElementValidationRules().');
    }

    // -------------------------------------------------------------------------
    // Field instantiation
    // -------------------------------------------------------------------------

    public function testFieldCanBeInstantiated(): void
    {
        $field = new WinkLayoutField([
            'handle' => 'winkLayout',
            'name'   => 'Wink Layout',
        ]);

        $this->assertInstanceOf(WinkLayoutField::class, $field);
        $this->assertSame('winkLayout', $field->handle);
    }
}
