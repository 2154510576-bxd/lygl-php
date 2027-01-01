<?php
/**
 * 命名空间：Admin\Model
 * 该模型类位于 Admin 模块的 Model 目录下
 */
namespace Admin\Model;

/**
 * 引入 ThinkPHP 框架的基础模型类
 */
use Think\Model;

/**
 * Class UserModel
 * 用户模型类，负责与用户表（如 think_user）进行交互
 * 包含用户登录验证、密码加密、密码修改、用户列表、添加、删除、权限判断等业务逻辑
 */
class UserModel extends Model {

    /**
     * 登录校验方法
     * 依次验证验证码、空值、账号密码，并返回校验结果
     *
     * @param array $post 包含 username, password, captcha 的数组
     * @return array 返回统一格式的结果数组：['status' => bool, 'msg' => string, 'data' => array]
     */
    public function loginCheck($post) {
        /**
         * 实例化 ThinkPHP 验证码类 Verify
         * 用于校验用户提交的验证码是否与 session 中存储的一致
         * @var \Think\Verify $verify
         */
        $verify = new \Think\Verify();

        // 验证码校验，若失败则直接返回错误信息
        if (!$verify->check($post['captcha'])) {
            return ['status' => false, 'msg' => '验证码错误！', 'data' => []];
        }

        // 检查用户名或密码是否为空
        if (empty($post['username']) || empty($post['password'])) {
            return ['status' => false, 'msg' => '用户名/密码不能为空!', 'data' => []];
        }

        /**
         * 调用内部方法 checkUserPwd 校验账号密码
         * @var array $res
         */
        $res = $this->checkUserPwd($post['username'], $post['password']);

        // 若账号密码校验失败，直接返回错误结果
        if (!$res['status']) {
            return $res;
        }

        // 所有校验通过，返回登录成功，并携带用户信息
        return ['status' => true, 'msg' => '登录成功!', 'data' => $res['data']];
    }

    /**
     * 私有方法：对用户密码进行 MD5 加密
     * 加密规则：密码 + 配置中的盐值（PWD_SALT），然后进行 MD5
     *
     * @param string $pwd 用户输入的明文密码
     * @return string 加密后的密文
     */
    private function md5Password($pwd) {
        /**
         * 从配置文件中读取密码盐值（在应用配置中定义）
         * @var string $salt
         */
        $salt = C('PWD_SALT');

        // 拼接盐值后进行 MD5 加密
        return md5($pwd . $salt);
    }

    /**
     * 校验指定用户名和密码是否匹配
     * 根据用户名和加密后的密码查询数据库
     *
     * @param string $username 用户名
     * @param string $pwd      用户输入的明文密码（内部会自动加密）
     * @return array 返回结果，包含状态、提示信息及用户数据（若成功）
     */
    public function checkUserPwd($username, $pwd) {
        /**
         * 将明文密码转为加密密文
         * @var string $pwdMd5
         */
        $pwdMd5 = $this->md5Password($pwd);

        /**
         * 根据用户名和加密密码查询用户记录
         * @var array|false $userInfo
         */
        $userInfo = $this->where([
            'username' => $username,
            'password' => $pwdMd5
        ])->find();

        // 若查询到用户，则返回成功并附带用户数据；否则返回失败
        if ($userInfo) {
            return ['status' => true, 'msg' => '账号密码正确', 'data' => $userInfo];
        } else {
            return ['status' => false, 'msg' => '账号或密码错误!', 'data' => []];
        }
    }

    /**
     * 修改当前登录用户的密码
     * 校验旧密码是否正确，新密码与确认密码是否一致，且新密码不能与旧密码相同
     *
     * @param string $username 当前登录用户名
     * @param string $oldPwd   用户输入的旧密码（明文）
     * @param string $newPwd   用户输入的新密码（明文）
     * @param string $repwd    确认新密码（明文）
     * @return array 返回操作结果状态及提示信息
     */
    public function changePassword($username, $oldPwd, $newPwd, $repwd) {
        // 检查各项密码是否为空
        if (empty($oldPwd) || empty($newPwd) || empty($repwd)) {
            return ['status' => false, 'msg' => '原密码/新密码/确认密码不能为空！'];
        }

        // 验证旧密码是否正确（调用 checkUserPwd 方法）
        $res = $this->checkUserPwd($username, $oldPwd);
        if (!$res['status']) {
            // 若旧密码错误，直接返回错误信息
            return $res;
        }

        /**
         * 获取校验通过后的用户数据
         * @var array $userInfo
         */
        $userInfo = $res['data'];

        /**
         * 生成新密码的加密密文
         * @var string $newPwdMd5
         */
        $newPwdMd5 = $this->md5Password($newPwd);

        /**
         * 准备更新数据，包含用户ID和新密码密文
         * @var array $updateData
         */
        $updateData = [
            'id'       => $userInfo['id'],
            'password' => $newPwdMd5,
        ];

        /**
         * 执行更新操作，save 方法返回影响的行数（或 false）
         * @var int|false $res
         */
        $res = $this->save($updateData);

        // 根据返回值判断更新结果
        if ($res === false) {
            // 数据库错误
            return ['status' => false, 'msg' => '密码修改失败（数据库更新错误）！'];
        } elseif ($res === 0) {
            // 影响行数为0，表示新密码与旧密码相同（因为数据库值未变化）
            return ['status' => false, 'msg' => '新密码与原密码相同！'];
        } else {
            // 更新成功
            return ['status' => true, 'msg' => '密码修改成功！'];
        }
    }

    /**
     * 判断当前用户是否已登录
     * 根据 session 中是否存在 username 判断
     *
     * @return bool 已登录返回 true，否则 false
     */
    public function isLogin() {
        /**
         * 获取当前会话中的用户名
         * @var string|null $username
         */
        $username = session('username');

        // 若用户名非空，则认为已登录
        return !empty($username);
    }

    /**
     * 获取用户列表（分页），支持关键词搜索
     * 排除当前登录用户自身，按角色升序、创建时间降序排列
     *
     * @param string $keyword  搜索关键词（匹配用户名）
     * @param int    $pageSize 每页显示的记录数，默认 5
     * @return array 返回包含列表数据（含角色名称）和分页 HTML 的数组
     */
    public function getUserList($keyword = '', $pageSize = 5) {
        /**
         * 查询条件数组 $map
         * @var array $map
         */
        $map = [];

        // 如果有关键词，添加用户名模糊查询条件
        if (!empty($keyword)) {
            $map['username'] = ['like', "%{$keyword}%"];
        }

        // 排除当前登录用户（不能看到自己）
        $map['id'] = ['neq', session('id')];

        /**
         * 统计符合条件的总记录数
         * @var int $count
         */
        $count = $this->where($map)->count();

        /**
         * 实例化 ThinkPHP 分页类 Page
         * @var \Think\Page $Page
         */
        $Page = new \Think\Page($count, $pageSize);

        /**
         * 分页配置参数
         */
        $Page->rollPage = 5;          // 分页栏显示的页码数
        $Page->lastSuffix = false;    // 最后一页不显示为总页数，而是显示具体数字

        // 设置分页文字标签
        $Page->setConfig('prev', '上一页');
        $Page->setConfig('next', '下一页');
        $Page->setConfig('last', '末页');
        $Page->setConfig('first', '首页');

        /**
         * 生成分页 HTML（未经过样式处理）
         * @var string $pageHtml
         */
        $pageHtml = $Page->show();

        /**
         * 调用自定义函数 bootstrap_page_style 对分页 HTML 进行 Bootstrap 样式适配
         * （该函数通常定义在公共函数文件中）
         * @var string $pageHtml
         */
        $pageHtml = bootstrap_page_style($pageHtml);

        /**
         * 执行查询，获取当前页数据
         * @var array $list
         */
        $list = $this->where($map)
                     ->order('role asc, create_time desc')  // 先按角色升序（1超级管理员优先），再按创建时间降序
                     ->limit($Page->firstRow . ',' . $Page->listRows)
                     ->select();

        /**
         * 遍历列表，为每条记录添加角色名称字段 rolename
         * 注意使用 & 引用，以便修改原数组元素
         */
        foreach ($list as &$vo) {
            // 根据 role 字段值（1 或 2）赋予对应的中文角色名
            $vo['rolename'] = $vo['role'] == '1' ? '超级管理员' : '普通管理员';
        }
        unset($vo); // 解除引用，防止意外修改

        // 返回列表数据（若无数据则返回空数组）和分页 HTML
        return [
            'list'     => $list ?: [],
            'pageHtml' => $pageHtml,
        ];
    }

    /**
     * 判断指定用户是否为超级管理员
     *
     * @param int $id 用户 ID
     * @return bool 若用户存在且 role == 1 返回 true，否则 false
     */
    public function is_super($id) {
        /**
         * 根据 ID 查找用户记录
         * @var array|null $user
         */
        $user = $this->find($id);

        // 若用户存在且角色为 1（超级管理员），返回 true
        return $user && $user['role'] == 1;
    }

    /**
     * 添加新用户（由超级管理员操作）
     * 自动加密密码，移除确认密码字段，使用 Model 的 create 方法进行自动验证
     *
     * @param array $post 包含 username, password, repassword, role, userip 等字段
     * @return array 返回操作结果状态及提示信息
     */
    public function addUser($post) {
        /**
         * 对密码进行加密（覆盖原密码字段）
         * @var string $post['password']
         */
        $post['password'] = $this->md5Password($post['password']);

        // 移除确认密码字段（该字段不需要存入数据库）
        unset($post['repassword']);

        /**
         * 调用 Model 的 create 方法进行数据自动验证（基于模型定义的验证规则）
         * 若验证失败，create 返回 false，可通过 getError 获取错误信息
         */
        if (!$this->create($post)) {
            // 创建失败，返回验证错误信息
            return ['status' => false, 'msg' => $this->getError()];
        }

        /**
         * 执行添加操作，add 方法返回新增记录的自增 ID 或 false
         * @var int|false $res
         */
        $res = $this->add();

        // 根据添加结果返回
        return $res
            ? ['status' => true, 'msg' => '添加成功!', 'id' => $res]
            : ['status' => false, 'msg' => '添加失败!'];
    }
}