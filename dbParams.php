<?php
$this->dsn["dbEngine"] = getenv('BIB_DBENGINE');
$this->dsn["host"] = getenv('BIB_HOST');
$this->dsn["username"] = getenv('BIB_USERNAME');
$this->dsn["pwd"] = getenv('BIB_PWD');
$this->dsn["database"] = getenv('BIB_DATABASE');
$this->dsn["mode"] = getenv('BIB_MODE');