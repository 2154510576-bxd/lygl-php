<?php
namespace Admin\Model;
use Think\Model;

/**
 * 后台消息模型
 * 
 * 处理消息的完整业务逻辑：
 * - 数据验证（内容必填、类型合法）
 * - 自动完成（创建时间、更新时间）
 * - 添加消息（含文件上传及回滚）
 * - 编辑消息（含文件替换/删除）
 * - 删除消息（清理附件）
 * - 列表查询（连表城市、分页）
 */
class MessageModel extends Model{

    // 自动验证规则
    protected $_validate = array(
        array('content','require', '内容不能为空'),
        array('type', '1,2', '信息类型必须选择',0,'in'), // 0表示存在即验证，in表示在范围内
    );
    
    // 自动完成规则
    protected $_auto = array(
        array('create_time', 'time', 1, 'function'), // 1=新增时，调用 time() 函数填充
        array('update_time', 'time', 2, 'function'), // 2=更新时填充
    );

    /**
     * 添加消息（含文件上传）
     * 
     * 流程：
     * 1. 调用 create() 触发验证和自动完成，失败返回错误。
     * 2. 插入消息记录，失败返回错误。
     * 3. 若有上传文件，调用 File 模型上传并关联。
     * 4. 若文件上传或入库失败，则删除已插入的消息记录（回滚），保证数据一致性。
     * 
     * @param array $post 表单提交的数据（content, type, city, hot 等）
     * @return array ['status'=>0/1, 'msg'=>'提示', 'data'=>$mid]
     */
    public function addMessage($post) {
        // 数据验证和自动完成
        if (!$this->create($post)) {
            return ['status'=>0, 'msg'=>$this->getError()];
        }
        $mid = $this->add($post); // 执行插入，返回自增ID
        if (!$mid) {
            return ['status'=>0, 'msg'=>'信息添加失败'];
        }
        // 处理文件上传（如果表单中有文件）
        if(!empty($_FILES['file']['name'])) {
            $fileModel = D('File');
            $info = $fileModel->uploadFile(); // 上传文件，返回文件信息数组
            if(!$info) {
                $this->delete($mid); // 回滚：删除消息
                return ['status'=>0, 'msg'=>'文件上传失败:'.$fileModel->error];
            }
            $fileId = $fileModel->addFile($info, $mid); // 插入文件记录并关联 mid
            if(!$fileId) {
                $this->delete($mid);                  // 回滚消息
                $fileModel->delFile(null, $mid);      // 清理已上传的物理文件（防止垃圾）
                return ['status'=>0, 'msg'=>'文件信息入库失败'];
            }
        }
        return ['status'=>1, 'msg'=>'信息添加成功', 'data'=>$mid];
    }
    
    /**
     * 获取消息列表（支持类型筛选、分页，连表查询城市名称）
     * 
     * @param int $type 0=全部，1=观光，2=娱乐
     * @param int $pageSize 每页条数，默认5
     * @return array ['list'=>[], 'pageHtml'=>'']
     */
    public function getMessageList($type = 0, $pageSize = 5) {
        $map = [];
        if ($type > 0) {
            $map['message.type'] = $type; // 使用表别名，因为后面有 join
        }
        // 统计总记录数
        $count = $this->where($map)->count();
        // 实例化分页类
        $Page = new \Think\Page($count, $pageSize);
        $Page->rollPage = 5;          // 分页条显示页码数量
        $Page->lastSuffix = false;    // 最后一页不显示总页数
        // 自定义分页文字
        $Page->setConfig('prev','上一页');
        $Page->setConfig('next','下一页');
        $Page->setConfig('first','首页');
        $Page->setConfig('last','末页');
        $Page->parameter = ['type' => $type]; // 保持筛选参数在分页链接中
        $pageHtml = $Page->show();              // 生成分页 HTML
        $pageHtml = bootstrap_page_style($pageHtml); // 自定义函数，将分页样式改为 Bootstrap（函数需提前定义）
        // 查询列表数据：连表 city，获取城市名称，按热度降序、ID降序排列
        $list = $this->where($map)
                    ->join('left join city on message.city = city.id')
                    ->field('message.*, city.name as city_name')
                    ->order('message.hot desc, message.id desc')
                    ->limit($Page->firstRow.','.$Page->listRows)
                    ->select();
        return ['list' => $list ?: [], 'pageHtml' => $pageHtml];
    }
    
    /**
     * 获取消息详情（含关联附件信息）
     * 
     * @param int $id 消息ID
     * @return array|null 若不存在则返回 null，否则返回包含 file 字段的数组
     */
    public function getMessageDetail($id) {
        $data = $this->find($id);
        $fileModel = M('File');
        $file = $fileModel->where(['mid' => $id])->find();
        $data['file'] = $file ?: ['id' => 0]; // 若无附件，赋予默认空数组
        return $data;
    }
    
    /**
     * 编辑消息（含文件替换/删除）
     * 
     * 处理逻辑：
     * 1. 验证数据。
     * 2. 更新消息基本字段（content, description, type, city, hot）。
     * 3. 若上传了新文件，则删除旧文件（如有），再上传新文件并关联。
     * 4. 若勾选了“删除旧文件”（del_file=1）且没有上传新文件，则删除旧文件。
     * 
     * @param array $post 必须包含 id, old_file_id, del_file 以及基本字段
     * @return array
     */
    public function editMessage($post) {
        if(!$this->create($post)){
            return ['status'=>0, 'msg'=>$this->getError()];
        }
        $messageId = $post['id'];
        $oldFileId = $post['old_file_id'];   // 隐藏域保存旧文件ID
        $delFile = $post['del_file'];        // 是否勾选删除（值为1表示删除）
        // 构建更新数据
        $data = [
            'id' => $messageId,
            'content' => $post['content'],
            'description' => $post['description'],
            'type' => $post['type'],
            'city' => $post['city'],
            'hot' => $post['hot']
        ];
        $res = $this->save($data);
        if($res === false) {
            return ['status'=>0, 'msg'=>'信息更新失败'];
        }
        $fileModel = D('File');
        // 如果上传了新文件
        if(!empty($_FILES['file']['name'])){
            if($oldFileId) {
                $fileModel->delFile($oldFileId, $messageId); // 删除旧文件（物理和记录）
            }
            $info = $fileModel->uploadFile(); // 上传新文件
            if(!$info) {
                return ['status'=>0, 'msg'=>'上传失败:'.$fileModel->error];
            }
            $fileModel->addFile($info, $messageId); // 关联新文件
        }
        // 如果勾选了删除旧文件，且没有上传新文件，则单独删除旧文件
        if($delFile == 1 && $oldFileId && empty($_FILES['file']['name'])){
            $fileModel->delFile($oldFileId, $messageId);
        }
        return ['status'=>1, 'msg'=>'信息修改成功'];
    }
    
    /**
     * 删除消息（同时删除所有关联附件）
     * 
     * @param int $id 消息ID
     * @return bool 成功返回 true，失败返回 false
     */
    public function delMessage($id) {
        $fileModel = D('File');
        $fileModel->delFile(null, $id); // 删除该消息的所有附件（null 表示不限制 file id）
        return $this->delete($id) ? true : false;
    }
}
