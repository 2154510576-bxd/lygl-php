<?php
namespace Admin\Controller;
use Think\Controller;

class CityController extends BaseController{
    public function doAdd() {
        if(IS_POST){
            $post = I('post.');
            $cityModel = D('City');
            if (!$cityModel->create($post)) {
                $this->error($cityModel->getError());
            }
            if ($cityModel->add($post)) {
                $this->success('添加成功', U('doList'));
            } else {
                $this->error('添加失败');
            }
        }else{
            $this->display();
        }
    }

	public function doList(){
	    $pageSize = 10;
	    $cityModel = D('City');
	    $res = $cityModel->getAdminList($pageSize);
	    $this->assign('data', $res['list']);
	    $this->assign('pageHtml', $res['pageHtml']);
	    $this->display();
	}

    public function doDel(){
        $id = I('id');
        $cityModel = D('City');
        if($cityModel->delete($id)){
            $this->success('删除成功');
        }else{
            $this->error('删除失败');
        }
    }
}
