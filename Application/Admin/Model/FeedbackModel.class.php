<?php
// ============================================================
// 后台 - 反馈模型（Admin模块）
// 作用：处理后台反馈管理的数据库操作
//       包括：查询反馈列表、添加回复、删除反馈（级联删除回复）
// 对应数据表：feedback（反馈表）、feedback_reply（回复表）
// ============================================================
namespace Admin\Model;
use Think\Model;

class FeedbackModel extends Model{
    // ---------- 自动验证规则 ----------
    // 在调用 create() 方法时自动校验字段
    protected $_validate = array(
        // 验证 content 字段为必填
        array('content','require', '反馈内容不能为空'),
    );

    // ---------- 自动填充规则 ----------
    // 在新增/更新数据时自动填充时间字段
    protected $_auto = array(
        // 新增数据时（1），自动填充 create_time 为当前时间戳
        array('create_time', 'time', 1, 'function'),
        // 更新数据时（2），自动填充 update_time 为当前时间戳
        array('update_time', 'time', 2, 'function'),
    );

    /**
     * 获取反馈列表（带分页和回复数据）
     * @param int $type     反馈类型筛选：0=全部，1=咨询，2=建议，3=投诉
     * @param int $pageSize 每页显示条数，默认10条
     * @return array        返回包含 list（反馈列表）和 pageHtml（分页HTML）的数组
     */
    public function getFeedbackList($type = 0, $pageSize = 10) {
        // 构建查询条件：按类型筛选
        $map = [];
        if ($type > 0) {
            $map['type'] = $type;
        }

        // 统计符合条件的总记录数
        $count = $this->where($map)->count();

        // 实例化ThinkPHP分页类
        $Page = new \Think\Page($count, $pageSize);
        $Page->rollPage = 5;           // 分页栏显示的页码数量
        $Page->lastSuffix = false;     // 最后一页不显示后缀
        $Page->setConfig('prev','上一页');   // 上一页按钮文字
        $Page->setConfig('next','下一页');   // 下一页按钮文字
        $Page->setConfig('first','首页');    // 首页按钮文字
        $Page->setConfig('last','末页');     // 末页按钮文字
        $Page->parameter = ['type' => $type]; // 分页链接携带type参数

        // 生成分页HTML，并转换为Bootstrap风格
        $pageHtml = $Page->show();
        $pageHtml = bootstrap_page_style($pageHtml);

        // 查询当前页的反馈数据：按ID倒序，取当前页记录
        $list = $this->where($map)
                    ->order('id desc')
                    ->limit($Page->firstRow.','.$Page->listRows)
                    ->select();

        // 查询每条反馈的回复列表和回复数
        $replyModel = M('FeedbackReply'); // 实例化回复表
        foreach ($list as &$vo) { // 引用传递，直接修改$list中的元素
            // 查询该反馈ID下的所有回复
            $replies = $replyModel->where(['feedback_id' => $vo['id']])
                ->order('id asc')
                ->select();
            // 附加回复列表到反馈数据中
            $vo['replies'] = $replies ?: [];
            // 统计回复条数
            $vo['reply_count'] = count($vo['replies']);
        }
        unset($vo); // 解除引用，避免后续操作意外修改数组

        // 返回结果
        return [
            'list' => $list ?: [],
            'pageHtml' => $pageHtml,
        ];
    }

    /**
     * 添加一条回复记录
     * @param int    $feedbackId 要回复的反馈ID
     * @param string $content    回复内容
     * @param string $operator   操作员名称（默认为"官方回复"）
     * @return bool              true=成功，false=失败
     */
    public function addReply($feedbackId, $content, $operator = '') {
        // 参数校验：反馈ID必须有效，回复内容不能为空
        if ($feedbackId <= 0 || trim($content) === '') {
            return false;
        }
        // 组装回复数据
        $replyData = [
            'feedback_id' => intval($feedbackId), // 关联的反馈ID
            'name' => trim($operator) ?: '官方回复', // 回复者名称，空则默认"官方回复"
            'content' => $content,                   // 回复内容
            'likes' => 0,                            // 初始点赞数为0
            'create_time' => time(),                 // 回复创建时间
        ];
        // 实例化回复表模型并写入数据
        $replyModel = M('FeedbackReply');
        $result = $replyModel->add($replyData);
        if ($result) {
            // 回复成功后，同步更新反馈主表的 update_time 字段
            $this->where(['id' => $feedbackId])->save(['update_time' => time()]);
        }
        return $result !== false;
    }

    /**
     * 删除反馈（同时删除该反馈下的所有回复）
     * @param int $id 要删除的反馈ID
     * @return bool   true=成功，false=失败
     */
    public function delFeedback($id) {
        $id = intval($id);
        if ($id <= 0) {
            return false;
        }
        // 先删除该反馈下的所有回复记录（级联删除）
        $replyModel = M('FeedbackReply');
        $replyModel->where(['feedback_id' => $id])->delete();
        // 再删除反馈主记录
        return $this->delete($id) !== false;
    }
}
