<?php
// ============================================================
// 前台 - 反馈模型（Home模块）
// 作用：处理反馈相关的数据库操作，包括查询反馈列表、关联回复数据
// 对应数据表：feedback（反馈表）、feedback_reply（回复表）
// ============================================================
namespace Home\Model;
use Think\Model;

class FeedbackModel extends Model{
    // ---------- 自动验证规则 ----------
    // 在调用 create() 方法时自动校验字段，确保数据合法性
    protected $_validate = array(
        // 验证 content 字段为必填，否则提示"反馈内容不能为空"
        array('content','require', '反馈内容不能为空'),
    );

    // ---------- 自动填充规则 ----------
    // 在新增/更新数据时自动填充指定字段的值
    protected $_auto = array(
        // 新增数据时（1），自动填充 create_time 字段为当前时间戳
        array('create_time', 'time', 1, 'function'),
        // 更新数据时（2），自动填充 update_time 字段为当前时间戳
        array('update_time', 'time', 2, 'function'),
    );

    /**
     * 获取反馈列表（带分页和回复数据）
     * @param int $type     反馈类型筛选：0=全部，1=咨询，2=建议，3=投诉
     * @param int $pageSize 每页显示条数，默认10条
     * @return array        返回包含 list（反馈列表）和 pageHtml（分页HTML）的数组
     */
    public function getFeedbackList($type = 0, $pageSize = 10) {
        // 构建查询条件：如果传入了具体类型，则按类型筛选
        $map = [];
        if ($type > 0) {
            $map['type'] = $type;
        }

        // 统计符合条件的总记录数（用于分页计算）
        $count = $this->where($map)->count();

        // 实例化ThinkPHP分页类
        $Page = new \Think\Page($count, $pageSize);
        $Page->rollPage = 5;           // 分页栏每页显示的页数
        $Page->lastSuffix = false;     // 最后一页不显示后缀
        $Page->setConfig('prev','上一页');   // 设置"上一页"按钮文字
        $Page->setConfig('next','下一页');   // 设置"下一页"按钮文字
        $Page->setConfig('first','首页');    // 设置"首页"按钮文字
        $Page->setConfig('last','末页');     // 设置"末页"按钮文字
        $Page->parameter = ['type' => $type]; // 分页链接中携带type参数，保持筛选状态

        // 生成分页HTML代码
        $pageHtml = $Page->show();
        // 将默认分页样式转换为Bootstrap风格的分页样式
        $pageHtml = bootstrap_page_style($pageHtml);

        // 查询当前页的反馈数据：按ID倒序排列，取当前页对应的记录
        $list = $this->where($map)
                    ->order('id desc')
                    ->limit($Page->firstRow.','.$Page->listRows)
                    ->select();

        // 查询每条反馈的回复列表、回复数和总点赞数
        $replyModel = M('FeedbackReply'); // 实例化回复表模型
        foreach ($list as &$vo) { // 使用引用传递(&)，直接修改原数组中的元素
            // 根据反馈ID查询该反馈下的所有回复，按ID升序排列
            $replies = $replyModel->where(['feedback_id' => $vo['id']])
                ->order('id asc')
                ->select();
            // 将回复列表附加到当前反馈数据中，没有回复则赋空数组
            $vo['replies'] = $replies ?: [];
            // 统计回复总条数
            $vo['reply_count'] = count($vo['replies']);

            // 计算总点赞数：遍历所有回复，累加每条回复的likes字段值
            $totalLikes = 0;
            foreach ($vo['replies'] as $r) {
                $totalLikes += intval($r['likes']);
            }
            $vo['total_likes'] = $totalLikes;
        }

        // 返回结果数组：反馈列表和分页HTML
        return [
            'list' => $list ?: [],
            'pageHtml' => $pageHtml,
        ];
    }
}
