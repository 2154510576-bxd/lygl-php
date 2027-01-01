<?php
/**
 * 命名空间：Admin\Controller
 * 该控制器位于 Admin 模块的 Controller 目录下
 */
namespace Admin\Controller;

/**
 * 引入 ThinkPHP 框架的核心控制器类
 * 以便继承 Controller 类并使用其提供的方法
 */
use Think\Controller;

/**
 * Class BaseController
 * 后台基础控制器，所有后台控制器都应继承此类
 * 在初始化时进行权限验证，检查用户是否已登录
 */
class BaseController extends Controller {

    /**
     * 控制器初始化方法
     * 该方法会在控制器实例化后、执行具体动作（Action）之前被自动调用
     * 用于执行公共的初始化逻辑，此处用于用户登录状态验证
     *
     * @return void
     */
    public function _initialize() {

        /**
         * 白名单数组 $whiteList
         * 定义不需要登录验证的控制器和动作列表
         * 格式：'控制器名' => ['动作名1', '动作名2', ...]
         * 注意：控制器名和动作名在数组中保持原大小写，后面比较时会统一转为小写
         */
        $whiteList = [
            'User' => ['login', 'logout', 'checklogin', 'captcha']
        ];

        /**
         * 获取当前请求的控制器名称（常量 CONTROLLER_NAME 由 ThinkPHP 自动定义）
         * 转换为小写，用于后续与白名单中的控制器名进行不区分大小写的比较
         *
         * @var string $currentController 当前控制器名称（小写）
         */
        $currentController = strtolower(CONTROLLER_NAME);

        /**
         * 获取当前请求的动作名称（常量 ACTION_NAME 由 ThinkPHP 自动定义）
         * 转换为小写，用于后续与白名单中的动作名进行不区分大小写的比较
         *
         * @var string $currentAction 当前动作名称（小写）
         */
        $currentAction = strtolower(ACTION_NAME);

        /**
         * 标志变量 $isAllow
         * 用于标记当前请求是否在白名单中，即是否允许跳过登录验证
         * 初始值为 false，表示默认不允许
         *
         * @var bool $isAllow
         */
        $isAllow = false;

        /**
         * 遍历白名单数组 $whiteList
         * 检查当前控制器和动作是否匹配白名单中的某一项
         *
         * @var string $ctrl   白名单中的控制器名（原大小写）
         * @var array  $actions 该控制器对应的白名单动作数组
         */
        foreach ($whiteList as $ctrl => $actions) {

            /**
             * 将白名单中的控制器名转为小写后与当前控制器名比较
             * 并检查当前动作名是否在该控制器的白名单动作数组中
             * in_array() 第三个参数未设为 true，表示进行宽松比较（不区分类型），但此处值均为字符串，等效
             */
            if (strtolower($ctrl) == $currentController && in_array($currentAction, $actions)) {

                /**
                 * 若匹配成功，则将 $isAllow 设为 true
                 * 表示当前请求可以跳过登录验证
                 */
                $isAllow = true;

                /**
                 * 跳出循环，不再继续遍历剩余的白名单项
                 */
                break;
            }
        }

        /**
         * 如果当前请求不在白名单中（$isAllow 为 false）
         * 并且 session 中没有 'username'（即用户未登录）
         * 则执行错误提示，拦截请求
         */
        if (!$isAllow && !session('username')) {

            /**
             * 调用父类 Controller 的 error 方法
             * 输出错误提示信息，并跳转到指定 URL
             *
             * 参数说明：
             * 1. 错误提示信息：'请先登录验证身份再继续~'
             * 2. 跳转地址：U('Admin/User/login') 生成 Admin 模块 User 控制器的 login 动作的 URL
             * 3. 等待时间：1 秒后自动跳转
             */
            $this->error('请先登录验证身份再继续~', U('Admin/User/login'), 1);
        }
    }
}