<?php
// ============================================================
// 前台 - 反馈控制器（Home模块）
// 作用：处理用户端反馈相关的页面请求
//       包括：反馈列表展示、用户提交反馈
// ============================================================
namespace Home\Controller;
use Think\Controller;

class FeedbackController extends Controller {
    /**
     * 反馈首页 - 展示反馈列表和提交表单
     * 访问路径：index.php/Home/Feedback/index
     */
    public function index() {
        // 确保反馈相关的数据表存在（不存在则自动创建）
        ensure_feedback_tables();

        // 实例化反馈模型，获取反馈列表数据（全部类型，每页10条）
        $feedbackModel = D('Feedback');
        $res = $feedbackModel->getFeedbackList(0, 10);

        // 将反馈列表数据分配给视图模板
        $this->assign('data', $res['list']);
        // 将分页HTML代码分配给视图模板
        $this->assign('pageHtml', $res['pageHtml']);
        // 渲染并输出视图模板
        $this->display();
    }

    /**
     * 处理用户提交反馈（仅接受POST请求）
     * 访问路径：index.php/Home/Feedback/submit
     */
    public function submit() {
        // 安全检查：只允许POST方式提交，防止非法访问
        if (!IS_POST) {
            $this->error('非法请求');
        }

        // 接收POST表单提交的所有数据
        $post = I('post.');
        // 实例化反馈模型
        $feedbackModel = D('Feedback');

        // 手动设置提交时间（创建时间和更新时间）
        $post['create_time'] = time();
        $post['update_time'] = time();
        // 设置状态为1（正常状态）
        $post['status'] = 1;

        // 使用ThinkPHP的create方法进行数据验证（触发模型的$_validate规则）
        if ($feedbackModel->create($post)) {
            // 验证通过，将数据写入数据库
            if ($feedbackModel->add($post)) {
                // 提交成功，跳转回反馈列表页并显示成功提示
                $this->success('提交成功，感谢您的反馈！', U('Feedback/index'));
            } else {
                // 数据库写入失败
                $this->error('提交失败，请稍后重试');
            }
        } else {
            // 数据验证不通过，返回模型的错误信息
            $this->error($feedbackModel->getError());
        }
    }
}
