<?php
namespace Home\Model;
use Think\Model;

class GuideModel extends Model{
    protected $trueTableName = 'guide';

    public function getList($city_id = 0, $sort = 'views', $pageSize = 9){
        $map = ['status' => 1];
        if($city_id > 0) $map['city_id'] = $city_id;

        $order = 'id desc';
        if($sort === 'views') $order = 'views desc';
        if($sort === 'likes') $order = 'likes desc';

        $count = $this->where($map)->count();
        $Page = new \Think\Page($count, $pageSize);
        $Page->rollPage = 5;
        $Page->lastSuffix = false;
        $Page->setConfig('prev','上一页');
        $Page->setConfig('next','下一页');
        $Page->setConfig('first','首页');
        $Page->setConfig('last','末页');
        $Page->parameter = ['city_id' => $city_id, 'sort' => $sort];
        $pageHtml = bootstrap_page_style($Page->show());

        $list = $this->where($map)->order($order)->limit($Page->firstRow.','.$Page->listRows)->select();

        $cityModel = M('City');
        foreach($list as &$vo){
            $city = $cityModel->find($vo['city_id']);
            $vo['city_name'] = $city ? $city['name'] : '未知城市';
        }

        return ['list' => $list ?: [], 'pageHtml' => $pageHtml];
    }

    public function getDetail($id){
        $data = $this->where(['id' => $id, 'status' => 1])->find();
        if(!$data) return false;
        $cityModel = M('City');
        $city = $cityModel->find($data['city_id']);
        $data['city_name'] = $city ? $city['name'] : '未知城市';
        $this->where(['id' => $id])->setInc('views');

        // 将攻略描述的换行转换为HTML
        if (!empty($data['description'])) {
            $data['description_html'] = nl2br(htmlspecialchars($data['description']));
        } else {
            $data['description_html'] = '';
        }

        // 将攻略详情的换行转换为HTML
        if (!empty($data['content'])) {
            $data['content_html'] = nl2br(htmlspecialchars($data['content']));
        } else {
            $data['content_html'] = '';
        }

        // 格式化时间
        if (isset($data['create_time']) && $data['create_time'] > 0) {
            $data['create_time'] = date('Y-m-d H:i', $data['create_time']);
        } else {
            $data['create_time'] = '时间不详';
        }

        return $data;
    }

    public function getFeaturedList($limit = 6){
        return $this->where(['status' => 1, 'hot' => 1])->order('views desc, likes desc')->limit($limit)->select() ?: [];
    }
}
