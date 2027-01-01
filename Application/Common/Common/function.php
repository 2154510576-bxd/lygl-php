<?php
/**
 * 公共函数文件
 * 存放全局可用的辅助函数
 * 文件位置：通常在 /Application/Common/Common/function.php
 * 这些函数可在控制器、模型、视图等任何地方调用
 */

/**
 * 判断当前请求的控制器/动作是否与给定的标签匹配，用于在视图中高亮导航菜单
 * 支持预设标签：index、scenic_index、guide_index、feedback_index、login/register/profile
 * 也支持按动作名匹配（动作名作为标签）
 *
 * @param string $tag 标签名称，如 'index'、'scenic_index'、'login' 等
 * @return string 如果匹配则返回 'active'（用于CSS类），否则返回空字符串
 */
function is_active($tag) {
    /**
     * 获取当前请求的控制器名称（常量由 ThinkPHP 定义）
     * @var string $controller
     */
    $controller = CONTROLLER_NAME;

    /**
     * 获取当前请求的动作名称（常量由 ThinkPHP 定义）
     * @var string $action
     */
    $action = ACTION_NAME;

    /**
     * 根据不同的标签进行匹配判断
     */
    switch ($tag) {
        // 后台首页：匹配 Index 控制器的 index 动作
        case 'index':
            return ($controller == 'Index' && $action == 'index') ? 'active' : '';

        // 景点管理首页：匹配 Scenic 控制器的 index 动作
        case 'scenic_index':
            return ($controller == 'Scenic' && $action == 'index') ? 'active' : '';

        // 攻略管理首页：匹配 Guide 控制器的 index 动作
        case 'guide_index':
            return ($controller == 'Guide' && $action == 'index') ? 'active' : '';

        // 反馈管理首页：匹配 Feedback 控制器的 index 动作
        case 'feedback_index':
            return ($controller == 'Feedback' && $action == 'index') ? 'active' : '';

        // 用户相关页面（登录、注册、个人中心）：只要控制器是 User 就高亮
        case 'login':
        case 'register':
        case 'profile':
            return ($controller == 'User') ? 'active' : '';

        // 默认：按动作名匹配（若标签等于当前动作名则高亮）
        default:
            return ($action == $tag) ? 'active' : '';
    }
}

/**
 * 将 ThinkPHP 默认生成的分页 HTML 转换为 Bootstrap 样式
 * 替换标签和类名，使其适配 Bootstrap 的 .pagination 样式
 *
 * @param string $page_html 原始的分页 HTML 字符串
 * @return string 转换后的 Bootstrap 风格分页 HTML
 */
function bootstrap_page_style($page_html) {
    // 只有非空的分页内容才进行处理
    if ($page_html) {
        /**
         * 将外层 <div> 替换为 <ul class="pagination">
         * 原始分页通常以 <div> 包裹
         * @var string $page_show
         */
        $page_show = str_replace('<div>', '<ul class="pagination">', $page_html);
        $page_show = str_replace('</div>', '</ul>', $page_show);

        /**
         * 将当前页码的 <span class="current"> 替换为高亮的列表项
         * 变为 <li class="page-item active"><a class="page-link">...</a></li>
         */
        $page_show = str_replace(
            '<span class="current">',
            '<li class="page-item active"><a class="page-link" >',
            $page_show
        );
        $page_show = str_replace('</span>', '</a></li>', $page_show);

        /**
         * 将普通页码链接、上一页、下一页、末页、首页等链接的 <a> 标签
         * 包裹在 <li class="page-item"> 内
         * 使用数组批量替换不同类名（num, prev, next, end, first）
         * 替换为 <li class="page-item"><a class="page-link" 保留原属性
         */
        $page_show = str_replace(
            array(
                '<a class="num"',
                '<a class="prev"',
                '<a class="next"',
                '<a class="end"',
                '<a class="first"'
            ),
            '<li class="page-item"><a class="page-link" ',
            $page_show
        );

        /**
         * 将每个 </a> 闭合标签后面追加 </li>，完成列表项闭合
         * 注意：当前页码的 </a> 已经在前面被替换，这里处理其他链接
         */
        $page_show = str_replace('</a>', '</a></li>', $page_show);
    }

    // 返回处理后的 HTML，若原始为空则返回空字符串
    return $page_show;
}

/**
 * 字符串截取函数，支持多种字符编码，可添加省略号后缀
 * 优先使用 mb_substr，其次 iconv_substr，最后使用正则匹配
 *
 * @param string $str     待截取的字符串
 * @param int    $start   开始位置（从 0 开始）
 * @param int    $length  截取长度（字符数）
 * @param string $charset 字符编码，默认为 utf-8，支持 gb2312、gbk、big5
 * @param bool   $suffix  是否在截取后添加省略号 "..."
 * @return string 截取后的字符串（可能带有 "..."）
 */
function msubstr($str, $start = 0, $length, $charset = "utf-8", $suffix = true) {
    /**
     * 存储截取后的子串
     * @var string $slice
     */
    $slice = '';

    // 优先使用 mb_substr 扩展（多字节安全）
    if (function_exists("mb_substr")) {
        $slice = mb_substr($str, $start, $length, $charset);
    }
    // 其次使用 iconv_substr
    elseif (function_exists('iconv_substr')) {
        $slice = iconv_substr($str, $start, $length, $charset);
        // 若 iconv_substr 失败（返回 false），则置为空字符串
        if (false === $slice) {
            $slice = '';
        }
    }
    // 最后使用正则匹配方式（兼容无扩展环境）
    else {
        /**
         * 定义不同编码的字节匹配正则表达式
         * @var array $re
         */
        $re['utf-8']   = "/[\x01-\x7f]|[\xc2-\xdf][\x80-\xbf]|[\xe0-\xef][\x80-\xbf]{2}|[\xf0-\xff][\x80-\xbf]{3}/";
        $re['gb2312']  = "/[\x01-\x7f]|[\xb0-\xf7][\xa0-\xfe]/";
        $re['gbk']     = "/[\x01-\x7f]|[\x81-\xfe][\x40-\xfe]/";
        $re['big5']    = "/[\x01-\x7f]|[\x81-\xfe]([\x40-\x7e]|\xa1-\xfe])/";

        /**
         * 执行正则匹配，将所有字符（按字节）匹配到数组
         * @var array $match
         */
        preg_match_all($re[$charset], $str, $match);

        /**
         * 从匹配结果中截取指定范围的字符，并合并为字符串
         * @var string $slice
         */
        $slice = join("", array_slice($match[0], $start, $length));
    }

    // 如果 $suffix 为 true 且原始字符串长度大于截取后的长度（说明确实被截断）
    if ($suffix && strlen($str) > strlen($slice)) {
        return $slice . "..."; // 追加省略号
    }

    // 返回截取结果
    return $slice;
}

/**
 * 确保反馈（feedback）和反馈回复（feedback_reply）数据表存在
 * 若表不存在则自动创建
 * 该函数在应用初始化时或首次使用反馈功能时调用
 *
 * @return void
 */
function ensure_feedback_tables() {
    /**
     * 实例化 ThinkPHP 的 M() 方法，获取一个空的 Model 对象用于执行原生 SQL
     * @var \Think\Model $Model
     */
    $Model = M();

    /**
     * 尝试查询 feedback 表，若抛出异常则说明表不存在，执行建表语句
     */
    try {
        // 执行一个简单的 SELECT 语句，测试表是否存在
        $Model->query("SELECT 1 FROM `feedback` LIMIT 1");
    } catch (\Exception $e) {
        // 捕获异常，执行 CREATE TABLE 语句创建 feedback 表
        $Model->execute("CREATE TABLE IF NOT EXISTS `feedback` (
            `id`          INT(11)      NOT NULL AUTO_INCREMENT,
            `name`        VARCHAR(50)  DEFAULT '',
            `phone`       VARCHAR(20)  DEFAULT '',
            `type`        TINYINT(1)   DEFAULT 1,
            `content`     TEXT         NOT NULL,
            `status`      TINYINT(1)   DEFAULT 1,
            `create_time` INT(11)      DEFAULT 0,
            `update_time` INT(11)      DEFAULT 0,
            PRIMARY KEY (`id`)
        ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4");
    }

    /**
     * 尝试查询 feedback_reply 表，若不存在则创建
     */
    try {
        $Model->query("SELECT 1 FROM `feedback_reply` LIMIT 1");
    } catch (\Exception $e) {
        // 创建 feedback_reply 表
        $Model->execute("CREATE TABLE IF NOT EXISTS `feedback_reply` (
            `id`          INT(11)      NOT NULL AUTO_INCREMENT,
            `feedback_id` INT(11)      NOT NULL DEFAULT 0,
            `name`        VARCHAR(50)  DEFAULT '',
            `content`     TEXT         NOT NULL,
            `likes`       INT(11)      DEFAULT 0,
            `create_time` INT(11)      DEFAULT 0,
            PRIMARY KEY (`id`),
            KEY `feedback_id` (`feedback_id`)
        ) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4");
    }
}

/**
 * 根据文件存储路径生成可访问的 URL
 * 将相对路径中的 './' 替换为 '/'，并拼接网站根路径 __ROOT__
 *
 * @param string $savepath 数据库中存储的文件路径，如 './Uploads/2023/01/abc.jpg'
 * @return string 完整的可访问 URL，如 '/Public/Uploads/2023/01/abc.jpg'
 */
function get_file_url($savepath) {
    // 若路径为空，直接返回空字符串
    if (empty($savepath)) {
        return '';
    }

    /**
     * 将路径中的 './' 替换为 '/'，使得路径以根目录形式表示
     * 例如 './Uploads/file.jpg' -> '/Uploads/file.jpg'
     * @var string $savepath
     */
    $savepath = str_replace('./', '/', $savepath);

    /**
     * 拼接网站根目录前缀（__ROOT__ 是 ThinkPHP 常量，表示网站根路径）
     * 例如 __ROOT__ 为 '/project'，则返回 '/project/Uploads/file.jpg'
     */
    return __ROOT__ . $savepath;
}