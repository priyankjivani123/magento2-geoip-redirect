<?php
/**
 * Copyright (c) 2026 Priyank Jivani. All rights reserved.
 */

declare(strict_types=1);

namespace Priyank\GeoIpRedirect\Model\Config\Backend;

use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;

class SerializedArray extends ArraySerialized
{
    public function beforeSave()
    {
        $value = $this->getValue();
        if (is_array($value)) {
            unset($value['__empty']);
            $cleaned = [];
            foreach ($value as $key => $row) {
                if (!is_array($row)) {
                    continue;
                }
                $countries = strtoupper(trim((string)($row['countries'] ?? '')));
                if ($countries === '') {
                    continue;
                }
                $row['countries'] = preg_replace('/\s+/', '', $countries);
                $cleaned[$key] = $row;
            }
            $this->setValue($cleaned);
        }

        return parent::beforeSave();
    }
}
