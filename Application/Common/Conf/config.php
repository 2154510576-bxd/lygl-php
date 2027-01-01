<?php
return array(
	//'配置项'=>'配置值'
	'TMPL_PARSE_STRING' => array(
	'__STATIC__' => __ROOT__.'/Public/Static', // 全局静态资源路径别名
	'__TITLE__' => '旅游网', // 网站核心标题
	'__SUPPORT__' => '城市景点和旅游攻略 | 1组 ' 
	),// 页脚版权信息
	//数据库配置设置
	'DB_TYPE' => 'mysql', // 数据库类型
	'DB_HOST' => 'localhost', // 数据库服务器地址
	'DB_NAME' => 'lygl01', // 数据库名
	'DB_USER' => 'root', // 数据库用户名
	'DB_PWD' => '', // 数据库密码
	//密码盐值
	'PWD_SALT' => 'lygl01', 
	'DB_HOSTPORT' => '3306', // 数据库端口
	'DB_CHARSET' => 'utf8', // 数据库编码
	'DB_PREFIX' => '', // 数据库表前缀
	// 数据库调试模式：开启后可查看执行的SQL语句，便于排查问题
	'DB_DEBUG' => true, // 开发阶段开启， 上线后关闭
	// 开启调试模式：开发阶段必须开启，显示详细错误信息
	'APP_DEBUG' => false,
	// 调试模式下的错误显示方式：抛出异常，显示详细错误堆栈
	'APP_EXCEPTION_EXCEPTION' => true,
	//开启页面 trace信息
	'SHOW_PAGE_TRACE' => true,
);