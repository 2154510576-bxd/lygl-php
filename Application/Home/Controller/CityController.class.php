<?php
namespace Home\Controller;
use Think\Controller;

class CityController extends Controller {

    public function index(){
        $cityModel = D('City');
        $pageSize = 10;
        $count = $cityModel->count();
        $Page = new \Think\Page($count, $pageSize);
        $Page->rollPage = 5;
        $Page->lastSuffix = false;
        $Page->setConfig('prev','上一页');
        $Page->setConfig('next','下一页');
        $Page->setConfig('first','首页');
        $Page->setConfig('last','末页');
        $pageHtml = $Page->show();
        $pageHtml = bootstrap_page_style($pageHtml);

        $list = $cityModel->order('id desc')
                    ->limit($Page->firstRow.','.$Page->listRows)
                    ->select();
        
        $this->assign('list', $list);
        $this->assign('pageHtml', $pageHtml);
        $this->display();
    }

    public function doDetail(){
        $id = I('id', 0, 'intval');
        $cityModel = D('City');
        $data = $cityModel->find($id);
        if (!$data) {
            $this->error('城市不存在');
        }

        $messageModel = M('Message');
        $scenics = $messageModel->where(['city' => $id, 'status' => 1])
                              ->order('id desc')
                              ->select();

        $guideModel = D('Guide');
        $guides = $guideModel->where(['city_id' => $id, 'status' => 1])
                             ->order('id desc')
                             ->select();

        $this->assign('data', $data);
        $this->assign('scenics', $scenics);
        $this->assign('guides', $guides);
        $this->display();
    }
}
