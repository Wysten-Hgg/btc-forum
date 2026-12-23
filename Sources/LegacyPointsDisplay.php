<?php
namespace RainbowCity {
    // 只处理当前余额展示，不修改数据库取值和历史流水。
    class LegacyPointsDisplay
    {
        const DEADLINE = 1798732800; // 2027-01-01 00:00:00 +08:00

        public static function isClosed($now = null)
        {
            return ($now === null ? time() : $now) >= self::DEADLINE;
        }

        public static function balance($currency, $value, $now = null)
        {
            return self::isClosed($now) &&
                in_array(strtolower($currency), array('flm', 'eflm', 'rgp'), true) ? 0 : $value;
        }
    }
}

namespace {
    function rcityLegacyPointsClosed($now = null)
    {
        return \RainbowCity\LegacyPointsDisplay::isClosed($now);
    }

    function rcityLegacyPointsBalance($currency, $value, $now = null)
    {
        return \RainbowCity\LegacyPointsDisplay::balance($currency, $value, $now);
    }
}
