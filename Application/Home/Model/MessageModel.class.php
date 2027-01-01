<?php
namespace Home\Model;
use Think\Model;

/**
 * 前台消息模型（只读）
 * 
 * 仅提供前台列表和详情的查询，不涉及写入操作。
 * 与后台模型相比，此模型没有验证、自动完成、文件上传等逻辑。
 */
class MessageModel extends Model{

    /**
     * 获取消息列表（支持类型筛选和分页）
     * 
     * 用于前台景点列表，按创建时间倒序排列（最新在前）。
     * 
     * @param int $type 0=全部，1=观光，2=娱乐
     * @param int $pageSize 每页条数，默认5
     * @return array ['list'=>[], 'pageHtml'=>'']
     */
    public function getMessageList($type = 0, $pageSize = 5) {
        $map = [];
        if ($type > 0) {
            $map['type'] = $type;
        }
        $count = $this->where($map)->count();
        $Page = new \Think\Page($count, $pageSize);
        $Page->rollPage = 5;
        $Page->lastSuffix = false;
        $Page->setConfig('prev','上一页');
        $Page->setConfig('next','下一页');
        $Page->setConfig('first','首页');
        $Page->setConfig('last','末页');
        $Page->parameter = ['type' => $type];
        $pageHtml = $Page->show();
        $pageHtml = bootstrap_page_style($pageHtml);
        $list = $this->where($map)
                    ->order('create_time desc')
                    ->limit($Page->firstRow.','.$Page->listRows)
                    ->select();
        return ['list' => $list ?: [], 'pageHtml' => $pageHtml];
    }
    
    /**
     * 获取消息详情（含关联附件信息）
     * 
     * 查询指定 ID 的消息，并关联 file 表获取第一个附件。
     * 若没有附件，则返回默认数组 ['id'=>0]。
     * 
     * @param int $id 消息ID
     * @return array|null 若消息不存在返回 null，否则返回包含 file 字段的数组
     */
    public function getMessageDetail($id) {
        $data = $this->find($id);
        $fileModel = M('File');
        $file = $fileModel->where(['mid' => $id])->find();
        $data['file'] = $file ?: ['id' => 0];
        return $data;
    }
}
