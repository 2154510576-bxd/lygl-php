<?php
/**
 * 命名空间：Admin\Controller
 * 该控制器位于 Admin 模块的 Controller 目录下
 */
namespace Admin\Controller;

/**
 * 引入 ThinkPHP 框架的核心控制器类
 */
use Think\Controller;

/**
 * Class UserController
 * 用户管理控制器，继承 BaseController，自动进行登录验证（白名单方法除外）
 * 提供用户登录、验证码、登录校验、退出、修改密码、用户列表、添加、删除、编辑等功能
 */
class UserController extends BaseController {

    /**
     * 登录页面展示及自动跳转
     * 若用户已登录（通过 User 模型 isLogin 判断），则直接跳转到后台首页
     * 否则显示登录表单页面
     *
     * @return void
     */
    public function login() {
        /**
         * 实例化 User 模型（D 方法会优先调用自定义模型类）
         * @var \Admin\Model\UserModel $userModel
         */
        $userModel = D('User');

        // 检查是否已登录，若已登录则提示并跳转
        if ($userModel->isLogin()) {
            $this->success('已登录，正在跳转后台管理首页...', U('Admin/Index/index'), 1);
            exit; // 终止后续输出
        }

        // 未登录则渲染登录模板
        $this->display();
    }

    /**
     * 生成验证码图片
     * 使用 ThinkPHP 的 Verify 类，配置自定义参数
     *
     * @return void
     */
    public function captcha() {
        /**
         * 验证码配置数组
         * @var array $cfg
         */
        $cfg = array(
            'fontSize' => 12,        // 字体大小
            'useCurve' => false,     // 不使用干扰曲线
            'useNoise' => false,     // 不使用杂点
            'length'   => 4,         // 验证码位数
            'imageH'   => 38,        // 图片高度
            'imageW'   => 90,        // 图片宽度
            'fontttf'  => '4.ttf'    // 字体文件（需存在于 ThinkPHP 字体目录）
        );

        /**
         * 实例化 Verify 类并输出验证码图片
         * @var \Think\Verify $verify
         */
        $verify = new \Think\Verify($cfg);
        $verify->entry(); // 输出图片并保存验证码到 session
    }

    /**
     * 处理登录请求（校验用户名、密码、验证码）
     * 接收 POST 提交的登录数据，调用模型进行校验
     * 校验成功则记录用户会话信息并跳转后台首页；失败则返回登录页并提示错误
     *
     * @return void
     */
    public function checklogin() {
        /**
         * 获取 POST 提交的所有参数（经过 ThinkPHP 过滤）
         * @var array $post
         */
        $post = I('post.');

        /**
         * 整理登录所需数据，并进行 trim 处理防止空字符
         * @var array $loginData
         */
        $loginData = array(
            'username' => trim(isset($post['username']) ? $post['username'] : ''),
            'password' => trim(isset($post['password']) ? $post['password'] : ''),
            'captcha'  => trim(isset($post['captcha']) ? $post['captcha'] : '')
        );

        /**
         * 实例化 User 模型
         * @var \Admin\Model\UserModel $userModel
         */
        $userModel = D('User');

        /**
         * 调用模型中的登录校验方法，返回校验结果数组
         * @var array $loginRes
         */
        $loginRes = $userModel->loginCheck($loginData);

        // 判断登录结果
        if ($loginRes['status']) {
            // 登录成功，保存用户信息到 session
            session('id', $loginRes['data']['id']);
            session('username', $loginRes['data']['username']);
            session('admin_role', $loginRes['data']['role']);

            // 提示成功并跳转后台首页
            $this->success($loginRes['msg'], U('Admin/Index/index'), 1);
        } else {
            // 登录失败，返回登录页并显示错误信息
            $this->error($loginRes['msg'], U('Admin/User/login'));
        }
    }

    /**
     * 用户退出登录
     * 清空所有 session 数据，并跳转到网站首页
     *
     * @return void
     */
    public function logout() {
        // 清空所有 session（ThinkPHP 的 session(null) 会销毁所有会话数据）
        session(null);

        // 提示退出成功并跳转至首页（U('/') 生成网站根路径）
        $this->success('退出成功', U('/'), 1);
    }

    /**
     * 修改当前登录用户的密码
     * GET 请求显示修改密码表单；POST 请求处理修改逻辑
     * 修改成功后清空 session，要求重新登录
     *
     * @return void
     */
    public function changePwd() {
        // 判断是否为 POST 请求（常量 IS_POST 由 ThinkPHP 定义）
        if (IS_POST) {
            /**
             * 获取 POST 提交的数据
             * @var array $post
             */
            $post = I('post.');

            /**
             * 从 session 获取当前登录用户名
             * @var string $username
             */
            $username = session('username');

            // 若用户名不存在（未登录），则提示错误
            if (empty($username)) {
                $this->error('请先登录！');
                return;
            }

            /**
             * 提取并 trim 处理表单提交的旧密码、新密码、确认密码
             * @var string $oldPwd
             * @var string $newPwd
             * @var string $repwd
             */
            $oldPwd = trim(isset($post['oldpwd']) ? $post['oldpwd'] : '');
            $newPwd = trim(isset($post['newpwd']) ? $post['newpwd'] : '');
            $repwd  = trim(isset($post['repwd'])  ? $post['repwd']  : '');

            /**
             * 实例化 User 模型
             * @var \Admin\Model\UserModel $userModel
             */
            $userModel = D('User');

            /**
             * 调用模型中的修改密码方法，返回处理结果
             * @var array $res
             */
            $res = $userModel->changePassword($username, $oldPwd, $newPwd, $repwd);

            // 根据结果提示并跳转
            if ($res['status']) {
                // 修改成功，清空 session 强制重新登录
                session(null);
                $this->success($res['msg'], U('Admin/User/login'), 1);
            } else {
                // 修改失败，停留在当前页面并显示错误
                $this->error($res['msg']);
            }
        } else {
            // 非 POST 请求，显示修改密码模板
            $this->display();
        }
    }

    /**
     * 用户列表（仅超级管理员可访问）
     * 支持按关键词搜索用户，每页显示 5 条数据
     * 将数据列表、分页 HTML、关键词分配到模板并渲染
     *
     * @return void
     */
    public function doList() {
        /**
         * 实例化 User 模型
         * @var \Admin\Model\UserModel $userModel
         */
        $userModel = D('User');

        // 权限检查：仅 admin_role = 1（超级管理员）可访问
        if (session('admin_role') != 1) {
            $this->error('权限不足，仅限超级管理员操作！', U('Index/index'));
        }

        /**
         * 获取 GET 参数 keyword（关键词），并进行 trim 处理
         * @var string $keyword
         */
        $keyword = I('keyword', '', 'trim');

        /**
         * 每页显示条数
         * @var int $pageSize
         */
        $pageSize = 5;

        /**
         * 调用模型的分页列表方法，返回包含列表数据和分页 HTML 的数组
         * @var array $res
         */
        $res = $userModel->getUserList($keyword, $pageSize);

        // 分配模板变量
        $this->assign('data', $res['list']);      // 用户列表数据
        $this->assign('pageHtml', $res['pageHtml']); // 分页链接 HTML
        $this->assign('keyword', $keyword);        // 当前关键词（用于搜索框回显）

        // 渲染列表模板
        $this->display();
    }

    /**
     * 添加用户页面及处理添加请求（仅超级管理员）
     * GET 请求显示添加表单；POST 请求处理添加逻辑
     * 新用户默认 role = 2（普通管理员），IP 自动获取
     *
     * @return void
     */
    public function doAdd() {
        /**
         * 实例化 User 模型
         * @var \Admin\Model\UserModel $userModel
         */
        $userModel = D('User');

        // 权限检查
        if (session('admin_role') != 1) {
            $this->error('权限不足，仅限超级管理员操作！', U('Index/index'));
        }

        // 处理 POST 提交（添加操作）
        if (IS_POST) {
            /**
             * 获取 POST 数据
             * @var array $post
             */
            $post = I('post.');

            /**
             * 设置默认角色为 2（普通管理员）
             * @var int $post['role']
             */
            $post['role'] = 2;

            /**
             * 获取客户端 IP 并存入
             * @var string $post['userip']
             */
            $post['userip'] = get_client_ip(); // 调用 ThinkPHP 内置函数

            // 校验密码与确认密码是否一致
            if ($post['password'] != $post['repassword']) {
                $this->error('两次输入的密码不一致! ', U('User/doAdd'));
            }

            /**
             * 调用模型添加用户，返回结果数组
             * @var array $res
             */
            $res = $userModel->addUser($post);

            // 根据结果提示
            if ($res['status']) {
                $this->success($res['msg'], U('User/doList'));
            } else {
                $this->error($res['msg']); // 失败返回添加页
            }
        } else {
            // GET 请求，显示添加模板
            $this->display();
        }
    }

    /**
     * 删除用户（仅超级管理员）
     * 接收 POST 参数 id，执行删除操作
     *
     * @return void
     */
    public function doDel() {
        /**
         * 实例化 User 模型
         * @var \Admin\Model\UserModel $userModel
         */
        $userModel = D('User');

        /**
         * 获取 POST 提交的 id，并强制转换为整数，默认 0
         * @var int $id
         */
        $id = I('post.id', 0, 'intval');

        // 权限检查
        if (session('admin_role') != 1) {
            $this->error('权限不足，仅限超级管理员操作！', U('Index/index'));
        }

        // 调用模型删除方法，根据返回值判断成功或失败
        if ($userModel->delete($id)) {
            $this->success('删除成功', U('User/doList'));
        } else {
            $this->error('删除失败', U('User/doList'));
        }
    }

    /**
     * 编辑用户角色（仅超级管理员）
     * GET 请求显示编辑表单，GET 参数 id 指定要编辑的用户
     * POST 请求处理角色更新，不能修改自己的角色，且 admin 账号不可修改
     *
     * @return void
     */
    public function doEdit() {
        /**
         * 实例化 User 模型
         * @var \Admin\Model\UserModel $userModel
         */
        $userModel = D('User');

        // 权限检查
        if (session('admin_role') != 1) {
            $this->error('权限不足，仅限超级管理员操作！', U('Index/index'));
        }

        /**
         * 获取 GET 参数 id（要编辑的用户 ID），转换为整数
         * @var int $id
         */
        $id = I('get.id', 0, 'intval');

        // ID 合法性校验
        if ($id <= 0) {
            $this->error('ID参数异常', U('User/doList'));
        }

        // 禁止编辑自己（超级管理员不能修改自己的角色）
        if ($id == session('id')) {
            $this->error('不能编辑自己', U('User/doList'));
        }

        // 处理 POST 请求（更新角色）
        if (IS_POST) {
            /**
             * 查询该用户是否存在且用户名是否为 'admin'
             * @var array|false $target
             */
            $target = $userModel->find($id);

            // 若目标用户存在且用户名为 'admin'（系统预设账号），则禁止修改
            if ($target && $target['username'] == 'admin') {
                $this->error('admin账号角色不可修改', U('User/doList'));
            }

            /**
             * 获取 POST 提交的新角色，默认为 2（普通管理员）
             * @var int $role
             */
            $role = I('post.role', 2, 'intval');

            /**
             * 执行更新操作，返回影响行数（或 false）
             * @var int|false $res
             */
            $res = $userModel->where(['id' => $id])->save(['role' => $role]);

            // 根据结果反馈
            if ($res !== false) {
                $this->success('修改成功', U('User/doList'));
            } elseif ($res == 0) {
                $this->error('数据无变更', U('User/doList'));
            } else {
                $this->error('修改失败', U('User/doList'));
            }
        } else {
            // GET 请求，查询用户信息并显示编辑表单
            /**
             * 获取待编辑用户的信息
             * @var array|null $info
             */
            $info = $userModel->find($id);
            $this->assign('info', $info);
            $this->display();
        }
    }
}