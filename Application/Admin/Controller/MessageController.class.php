<?php
namespace Admin\Controller;
use Think\Controller;

/**
 * 后台消息管理控制器
 * 
 * 负责后台对景点/消息的增、删、改、查操作。
 * 继承自 BaseController（通常包含权限校验、公共方法等）。
 */
class MessageController extends BaseController{

    /**
     * 添加消息（GET显示表单，POST提交保存）
     * 
     * - GET请求：获取所有启用状态的城市列表，渲染添加页面。
     * - POST请求：接收表单数据，调用模型层 addMessage() 处理，根据返回结果跳转。
     * 
     * 注意：I('post.') 会自动过滤 XSS，提高安全性。
     */
    public function doAdd() {
        if(IS_POST){
            // 接收所有 POST 提交的表单数据
            $post = I('post.');
            $messageModel = D('Message');  // D() 实例化自定义模型（含业务逻辑）
            $res = $messageModel->addMessage($post);
            if ($res['status']) {
                // 成功：跳转到列表页，并显示成功消息
                $this->success($res['msg'], U('doList'));
            } else {
                // 失败：返回上一页并显示错误消息
                $this->error($res['msg']);
            }
        }else{
            // GET 请求：获取启用状态的城市，供下拉选择
            $cityModel = M('City');  // M() 实例化基础模型，只操作 city 表
            $cities = $cityModel->where(['status' => 1])->select();
            $this->assign('cities', $cities ?: []); // 防止模板中未定义变量报错
            $this->display(); // 渲染 doAdd.html
        }
    }
    
    /**
     * 消息列表（支持类型筛选、分页）
     * 
     * @param string $type 通过 GET 传递的类型（1=观光，2=娱乐），空则全部
     * @param int $pageSize 每页显示条数，固定为 3（可按需调整）
     * 
     * 调用模型 getMessageList() 返回列表数据和分页 HTML。
     */
    public function doList(){
        $type = I('type');         // 获取筛选类型
        $pageSize = 3;
        $messageModel = D('Message');
        $res = $messageModel->getMessageList($type, $pageSize);
        // 分配模板变量
        $this->assign('data', $res['list']);
        $this->assign('pageHtml', $res['pageHtml']);
        $this->assign('type', $type); // 保持筛选条件，用于模板中回显
        $this->display();
    }

    /**
     * 消息详情
     * 
     * 根据 ID 获取消息数据，并对内容进行安全过滤：
     * 1. htmlspecialchars_decode() —— 反转义，因为数据库中存储的是转义后的内容。
     * 2. strip_tags() —— 只允许 <p> <br> <h3> <h4> 标签，防止 XSS。
     * 
     * @param int $id 消息ID
     */
    public function doDetail(){
        $id = I('id');
        $messageModel = D('Message');
        $data = $messageModel->getMessageDetail($id);
        if (!$data) {
            $this->error('信息不存在');
        }
        // 内容清洗：先反转义，再删除非白名单标签
        $data['content'] = htmlspecialchars_decode($data['content']);
        $data['content'] = strip_tags($data['content'], '<p><br><h3><h4>');
        $this->assign('data',$data);
        $this->display();
    }
    
    /**
     * 编辑消息（GET展示编辑表单，POST提交更新）
     * 
     * GET：根据 ID 加载消息数据、关联附件、城市列表。
     * POST：接收数据并调用模型 editMessage()，处理文件替换/删除。
     * 
     * @param int $id 消息ID
     */
    public function doEdit(){
        $id = I('id');
        if(IS_POST){
            $post = I('post.');
            $post['id'] = $id; // 确保 ID 不被篡改
            $messageModel = D('Message');
            $res = $messageModel->editMessage($post);
            if($res['status']){
                $this->success($res['msg'], U('Message/doList'));
            }else{
                $this->error($res['msg']);
            }
        }else{
            $messageModel = D('Message');
            // 查找消息基本信息
            $data = $messageModel->find($id);
            // 获取该消息关联的第一个附件
            $fileModel = M('File');
            $data['file'] = $fileModel->where(['mid'=>$id])->find();
            // 获取所有启用城市
            $cityModel = M('City');
            $cities = $cityModel->where(['status' => 1])->select();
            $this->assign('cities', $cities ?: []);
            $this->assign('data', $data);
            $this->display();
        }
    }
    
    /**
     * 删除消息（物理删除，同时删除关联附件）
     * 
     * 调用模型 delMessage()，该方法会先删附件再删消息。
     * 
     * @param int $id
     */
    public function doDel(){
        $id = I('id');
        $model = D('Message');
        $res = $model->delMessage($id);
        if($res){
            $this->success('删除成功!');
        }else{
            $this->error('删除失败!');
        }
    }
}
