<?php
/**
 * 命名空间：Home\Controller
 * 该控制器位于 Home 模块（前台）的 Controller 目录下
 * 负责前台景点列表和景点详情的展示
 */
namespace Home\Controller;

/**
 * 引入 ThinkPHP 框架的核心控制器类，以便继承其方法
 */
use Think\Controller;

/**
 * Class ScenicController
 * 景点控制器，提供景点列表（支持筛选和分页）和景点详情页面
 */
class ScenicController extends Controller {

    /**
     * 景点列表动作（Action）
     * 功能：根据城市、类型筛选景点，支持分页展示，并返回列表数据
     *
     * @return void
     */
    public function index() {
        /**
         * 获取 GET 参数 city_id（城市ID），转为整数，默认 0
         * @var int $city_id
         */
        $city_id = I('city_id', 0, 'intval');

        /**
         * 获取 GET 参数 type（景点类型），trim 处理，默认空字符串
         * @var string $type
         */
        $type = I('type', '', 'trim');

        /**
         * 获取 GET 参数 pageSize（每页显示数量），转为整数，默认 12
         * @var int $pageSize
         */
        $pageSize = I('pageSize', 12, 'intval');

        /**
         * 实例化所需的数据表模型（使用 M 方法实例化基础模型）
         * @var \Think\Model $messageModel 景点表（message 表）模型
         * @var \Think\Model $fileModel    文件表模型
         * @var \Think\Model $cityModel    城市表模型
         */
        $messageModel = M('Message');
        $fileModel = M('File');
        $cityModel = M('City');

        /**
         * 构建查询条件：仅查询 status = 1（已发布）的景点
         * @var array $map
         */
        $map = ['message.status' => 1];

        // 若传递了城市ID且大于0，则添加城市筛选条件
        if ($city_id > 0) {
            $map['message.city'] = $city_id;
        }

        // 若传递了类型且不为空字符串，则添加类型筛选条件
        if ($type !== '') {
            $map['message.type'] = $type;
        }

        /**
         * 统计符合条件的景点总数（用于分页计算）
         * @var int $count
         */
        $count = $messageModel->where($map)->count();

        /**
         * 实例化 ThinkPHP 分页类 Page，传入总数和每页数量
         * @var \Think\Page $Page
         */
        $Page = new \Think\Page($count, $pageSize);

        /**
         * 分页配置参数
         */
        $Page->rollPage = 5;            // 分页栏显示的页码数量
        $Page->lastSuffix = false;      // 末页显示具体页码而不是“末页”文字

        // 设置分页文字标签
        $Page->setConfig('prev', '上一页');
        $Page->setConfig('next', '下一页');
        $Page->setConfig('first', '首页');
        $Page->setConfig('last', '末页');

        /**
         * 分页参数保留：将当前筛选条件 city_id 和 type 附加到分页链接中
         * 这样点击分页时能保留筛选状态
         * @var array $Page->parameter
         */
        $Page->parameter = ['city_id' => $city_id, 'type' => $type];

        /**
         * 生成原始分页 HTML
         * @var string $pageHtml
         */
        $pageHtml = $Page->show();

        /**
         * 调用自定义函数 bootstrap_page_style 将分页 HTML 转换为 Bootstrap 风格
         * @var string $pageHtml
         */
        $pageHtml = bootstrap_page_style($pageHtml);

        /**
         * 执行景点查询，关联城市表获取城市名称
         * 按热度降序、ID降序排列，并应用分页限制
         * @var array $list 景点列表
         */
        $list = $messageModel->where($map)
                            ->join('left join city on message.city = city.id')
                            ->field('message.*, city.name as city_name')
                            ->order('message.hot desc, message.id desc')
                            ->limit($Page->firstRow . ',' . $Page->listRows)
                            ->select();

        /**
         * 遍历景点列表，处理封面图片、名称显示、类型名称映射、城市名称默认值
         * 使用 & 引用传递以便修改原数组元素
         */
        foreach ($list as &$vo) {
            /**
             * 根据景点 ID（mid = 景点 id）查询文件表中关联的封面图片（取第一条）
             * @var array|false $file
             */
            $file = $fileModel->where(['mid' => $vo['id']])->find();

            /**
             * 生成封面图片可访问 URL，若不存在则为空字符串
             * @var string $vo['cover_img']
             */
            $vo['cover_img'] = $file ? get_file_url($file['savepath']) : '';

            /**
             * 将 content 字段赋值给 name（供模板展示用，可能因为业务需要将详细介绍作为名称显示）
             * @var string $vo['name']
             */
            $vo['name'] = $vo['content'];

            /**
             * 根据类型数字映射为中文类型名称（这里只处理了 1 和 2，可根据实际扩展）
             * @var string $vo['type_name']
             */
            $vo['type_name'] = '';
            if ($vo['type'] == '1') {
                $vo['type_name'] = '观光';
            }
            if ($vo['type'] == '2') {
                $vo['type_name'] = '娱乐';
            }

            // 若城市名称为空（可能关联不到），设为 '未知城市'
            if (empty($vo['city_name'])) {
                $vo['city_name'] = '未知城市';
            }
        }
        unset($vo); // 解除引用

        /**
         * 获取所有状态为启用（status = 1）的城市列表，用于前端筛选下拉框
         * @var array $cities
         */
        $cities = $cityModel->where(['status' => 1])->select() ?: [];

        /**
         * 分配模板变量
         */
        $this->assign('data', $list);         // 景点列表数据
        $this->assign('pageHtml', $pageHtml); // 分页 HTML
        $this->assign('cities', $cities);     // 城市列表（用于筛选下拉）
        $this->assign('city_id', $city_id);   // 当前选中的城市ID（用于回显）
        $this->assign('type', $type);         // 当前选中的类型（用于回显）

        /**
         * 渲染景点列表模板（Scenic/index.html）
         */
        $this->display();
    }

    /**
     * 景点详情动作（Action）
     * 功能：根据景点 ID 展示景点的完整信息
     *
     * @return void
     */
    public function detail() {
        /**
         * 获取 GET 参数 id（景点ID），转为整数，默认 0
         * @var int $id
         */
        $id = I('id', 0, 'intval');

        // 若 ID 无效，则提示错误
        if (!$id) {
            $this->error('景点不存在');
        }

        /**
         * 实例化所需的数据表模型
         * @var \Think\Model $messageModel 景点模型
         * @var \Think\Model $fileModel    文件模型
         */
        $messageModel = M('Message');
        $fileModel = M('File');

        /**
         * 查询指定 ID 且状态为 1（已发布）的景点详情，关联城市表获取城市名称
         * @var array|false $data 景点数据，若不存在则返回 false
         */
        $data = $messageModel->where(['message.id' => $id, 'message.status' => 1])
                            ->join('left join city on message.city = city.id')
                            ->field('message.*, city.name as city_name')
                            ->find();

        // 若景点不存在或未发布，则提示错误
        if (!$data) {
            $this->error('景点不存在');
        }

        /**
         * 获取该景点的封面图片（根据 mid = 景点 id 查询文件表，取第一条）
         * @var array|false $file
         */
        $file = $fileModel->where(['mid' => $id])->find();

        /**
         * 生成封面图片 URL
         * @var string $data['cover_img']
         */
        $data['cover_img'] = $file ? get_file_url($file['savepath']) : '';

        /**
         * 将 content 赋值给 name（展示用）
         * @var string $data['name']
         */
        $data['name'] = $data['content'];

        /**
         * 根据类型数字映射中文名称
         * @var string $data['type_name']
         */
        $data['type_name'] = '';
        if ($data['type'] == '1') {
            $data['type_name'] = '观光';
        }
        if ($data['type'] == '2') {
            $data['type_name'] = '娱乐';
        }

        // 若城市名称为空，设为 '未知城市'
        if (empty($data['city_name'])) {
            $data['city_name'] = '未知城市';
        }

        /**
         * 将景点详情数据分配到模板变量 data
         */
        $this->assign('data', $data);

        /**
         * 渲染景点详情模板（Scenic/detail.html）
         */
        $this->display();
    }
}