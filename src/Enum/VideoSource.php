<?php

declare(strict_types=1);

namespace GumPHP\VideoParser\Enum;

enum VideoSource: string
{
    case DOUYIN = 'douyin';          // 抖音 / 抖音火山版（原 火山小视频）
    case KUAIHOU = 'kuaishou';        // 快手
    case PIPIXIA = 'pipixia';         // 皮皮虾
    case WEIBO = 'weibo';             // 微博
    case WEISHI = 'weishi';           // 微视
    case LVZHOU = 'lvzhou';           // 绿洲
    case ZUIYOU = 'zuiyou';           // 最右
    case QUANMIN = 'quanmin';         // 度小视(原 全民小视频)
    case XIGUA = 'xigua';             // 西瓜
    case LISHIPIN = 'lishipin';       // 梨视频
    case PIPIGAOXIAO = 'pipigaoxiao'; // 皮皮搞笑
    case HUYA = 'huya';               // 虎牙
    case ACFUN = 'acfun';             // A站
    case DOUPAI = 'doupai';           // 逗拍
    case MEIPAI = 'meipai';           // 美拍
    case QUANMINKGE = 'quanminkge';   // 全民K歌
    case SIXROOM = 'sixroom';         // 六间房
    case XINPIANCHANG = 'xinpianchang'; // 新片场
    case HAOKAN = 'haokan';           // 好看视频
    case BILIBILI = 'bilibili';       // 哔哩哔哩
    case REDBOOK = 'redbook';         // 小红书

    /**
     * Get all video sources with their domain mappings
     */
    public static function getDomainMapping(): array
    {
        return [
            self::ACFUN->value => ['www.acfun.cn'],
            self::DOUPAI->value => ['doupai.cc'],
            self::DOUYIN->value => ['v.douyin.com', 'www.iesdouyin.com', 'www.douyin.com'],
            self::HAOKAN->value => ['haokan.baidu.com', 'haokan.hao123.com'],
            self::BILIBILI->value => ['www.bilibili.com', 'b23.tv', 'm.bilibili.com'],
            self::HUYA->value => ['v.huya.com'],
            self::KUAIHOU->value => ['v.kuaishou.com'],
            self::LISHIPIN->value => ['www.pearvideo.com'],
            self::LVZHOU->value => ['weibo.cn'],
            self::MEIPAI->value => ['meipai.com'],
            self::PIPIGAOXIAO->value => ['h5.pipigx.com'],
            self::PIPIXIA->value => ['h5.pipix.com'],
            self::QUANMIN->value => ['xspshare.baidu.com'],
            self::QUANMINKGE->value => ['kg.qq.com'],
            self::SIXROOM->value => ['6.cn'],
            self::WEIBO->value => ['weibo.com'],
            self::WEISHI->value => ['isee.weishi.qq.com'],
            self::XIGUA->value => ['v.ixigua.com', 'www.ixigua.com'],
            self::XINPIANCHANG->value => ['xinpianchang.com'],
            self::ZUIYOU->value => ['share.xiaochuankeji.cn'],
            self::REDBOOK->value => ['www.xiaohongshu.com', 'xhslink.com'],
        ];
    }
}