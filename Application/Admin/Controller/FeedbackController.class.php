<?php
// ============================================================
// 后台 - 反馈控制器（Admin模块）
// 作用：处理后台管理员对反馈的管理操作
//       包括：反馈列表、回复反馈、删除反馈、删除回复、安装数据表
// 权限限制：所有操作仅限超级管理员（admin_role == 1）
// ============================================================
namespace Admin\Controller;
use Think\Controller;

class FeedbackController extends BaseController{

    /**
     * 权限检查：验证当前登录用户是否为超级管理员
     * 如果不是超级管理员（admin_role != 1），跳转到首页并提示权限不足
     */
    private function checkSuperAdmin() {
        if (session('admin_role') != 1) {
            $this->error('权限不足，仅限超级管理员操作！', U('Index/index'));
        }
    }

    /**
     * 反馈管理列表页
     * 访问路径：index.php/Admin/Feedback/doList
     * 支持按反馈类型筛选（全部/咨询/建议/投诉）
     */
    public function doList() {
        // 权限检查：仅超级管理员可访问
        $this->checkSuperAdmin();
        // 确保数据表存在
        ensure_feedback_tables();
        // 获取筛选类型参数，默认0（全部）
        $type = I('type', 0, 'intval');
        // 调用模型获取反馈列表数据
        $feedbackModel = D('Feedback');
        $res = $feedbackModel->getFeedbackList($type, 10);
        // 分配数据到视图：反馈列表
        $this->assign('data', $res['list']);
        // 分配数据到视图：分页HTML
        $this->assign('pageHtml', $res['pageHtml']);
        // 分配数据到视图：当前筛选类型（用于保持下拉框选中状态）
        $this->assign('type', $type);
        // 渲染视图
        $this->display();
    }

    /**
     * 回复反馈页面（同时处理GET展示和POST提交）
     * GET请求：展示反馈详情和已有回复列表，以及回复表单
     * POST请求：处理管理员提交的回复内容
     */
    public function doReply() {
        // 权限检查：仅超级管理员可操作
        $this->checkSuperAdmin();
        // 确保数据表存在
        ensure_feedback_tables();

        if (IS_POST) {
            // ---------- POST请求：处理回复提交 ----------
            $post = I('post.');                          // 接收POST数据
            $id = I('request.id', 0, 'intval');          // 获取反馈ID（从URL参数中取）
            $reply = trim(isset($post['reply']) ? $post['reply'] : ''); // 获取并去除首尾空格的回复内容
            if ($reply === '') {
                // 回复内容为空
                $this->error('回复内容不能为空');
            }
            if ($id <= 0) {
                // 反馈ID无效
                $this->error('反馈ID无效，请从反馈管理列表进入回复页面');
            }
            // 调用模型方法添加回复
            $feedbackModel = D('Feedback');
            $result = $feedbackModel->addReply($id, $reply, session('username'));
            if ($result) {
                // 回复成功，跳转到反馈列表
                $this->success('回复成功', U('doList'));
            } else {
                // 回复失败，尝试获取数据库错误信息
                $dbError = M()->getDbError();
                $this->error('回复失败' . ($dbError ? '：' . $dbError : ''));
            }
        } else {
            // ---------- GET请求：展示反馈详情和回复页面 ----------
            $id = I('request.id', 0, 'intval'); // 获取URL中的反馈ID
            if ($id <= 0) {
                $this->error('反馈ID无效');
            }
            // 查询该反馈的详细信息
            $feedbackModel = M('Feedback');
            $data = $feedbackModel->find($id);
            if (!$data) {
                $this->error('反馈不存在');
            }
            // 查询该反馈的所有已有回复，按ID升序排列
            $replyModel = M('FeedbackReply');
            $replies = $replyModel->where(['feedback_id' => $id])->order('id asc')->select();
            // 分配反馈详情到视图
            $this->assign('data', $data);
            // 分配已有回复列表到视图
            $this->assign('replies', $replies ?: []);
            // 渲染视图
            $this->display();
        }
    }

    /**
     * 删除反馈（同时删除其所有回复）
     * 访问路径：index.php/Admin/Feedback/doDel?id=xxx
     */
    public function doDel() {
        // 权限检查
        $this->checkSuperAdmin();
        // 确保数据表存在
        ensure_feedback_tables();
        // 获取要删除的反馈ID
        $id = I('id', 0, 'intval');
        // 调用模型的删除方法（包含级联删除回复）
        $feedbackModel = D('Feedback');
        if ($feedbackModel->delFeedback($id)) {
            $this->success('删除成功');
        } else {
            $this->error('删除失败');
        }
    }

    /**
     * 删除单条回复
     * 访问路径：index.php/Admin/Feedback/delReply?id=xxx
     */
    public function delReply() {
        // 权限检查
        $this->checkSuperAdmin();
        // 确保数据表存在
        ensure_feedback_tables();
        // 获取要删除的回复ID
        $id = I('id', 0, 'intval');
        // 先查询该回复是否存在
        $replyModel = M('FeedbackReply');
        $reply = $replyModel->find($id);
        if (!$reply) {
            $this->error('回复不存在');
        }
        // 执行删除操作
        if ($replyModel->delete($id)) {
            $this->success('删除回复成功', U('Feedback/doList'));
        } else {
            $this->error('删除失败');
        }
    }

    /**
     * 安装/重建反馈数据表
     * 会先删除已有的 feedback 和 feedback_reply 表，然后重新创建
     * 注意：此操作会清空所有反馈数据！
     */
    public function installTable() {
        // 建表SQL：feedback（反馈主表）
        $sql1 = "DROP TABLE IF EXISTS `feedback`;
CREATE TABLE `feedback` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) DEFAULT '',
  `phone` VARCHAR(20) DEFAULT '',
  `type` TINYINT(1) DEFAULT 1,
  `content` TEXT NOT NULL,
  `status` TINYINT(1) DEFAULT 1,
  `create_time` INT(11) DEFAULT 0,
  `update_time` INT(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;";
        // 建表SQL：feedback_reply（回复表）
        $sql2 = "DROP TABLE IF EXISTS `feedback_reply`;
CREATE TABLE `feedback_reply` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `feedback_id` INT(11) NOT NULL DEFAULT 0,
  `name` VARCHAR(50) DEFAULT '',
  `content` TEXT NOT NULL,
  `likes` INT(11) DEFAULT 0,
  `create_time` INT(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `feedback_id` (`feedback_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;";
        // 执行SQL语句：按分号拆分，逐条执行
        $Model = M();
        foreach (explode(';', $sql1) as $stmt) {
            $stmt = trim($stmt);
            if (!empty($stmt)) { $Model->execute($stmt); }
        }
        foreach (explode(';', $sql2) as $stmt) {
            $stmt = trim($stmt);
            if (!empty($stmt)) { $Model->execute($stmt); }
        }
        // 创建成功，跳转到反馈列表
        $this->success('feedback 和 feedback_reply 表创建成功！', U('doList'));
    }
}
