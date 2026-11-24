<?php
unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost = '127.0.0.1';
$CFG->dbname = '@BD_NOMBRE@';
$CFG->dbuser = '@BD_USUARIO@';
$CFG->dbpass = '@BD_CLAVE@';
$CFG->prefix = 'mdl_';
$CFG->dboptions = ['dbpersist' => 0, 'dbport' => @BD_PUERTO@, 'dbsocket' => '', 'dbcollation' => ''];

$CFG->wwwroot = 'https://@FQDN@';
$CFG->dataroot = '@DATOS@';
$CFG->admin = 'admin';
$CFG->directorypermissions = 02770;

$CFG->routerconfigured = true;
$CFG->sslproxy = false;
$CFG->preventexecpath = true;
$CFG->pathtophp = '/usr/bin/php';
$CFG->pathtodu = '/usr/bin/du';
$CFG->pathtogs = '/usr/bin/gs';
$CFG->aspellpath = '';
$CFG->upgradekey = '@CLAVE_ACTUALIZACION@';
$CFG->xsendfile = 'X-Accel-Redirect';
$CFG->xsendfilealiases = ['/dataroot/' => $CFG->dataroot];
$CFG->debug = 0;
$CFG->debugdisplay = 0;
$CFG->cronclionly = 1;
$CFG->disableupdateautodeploy = true;
$CFG->disableonclickaddoninstall = true;
$CFG->disableupdatenotifications = false;
$CFG->site_is_public = false;
$CFG->cookiehttponly = true;
$CFG->cookiesecure = true;
$CFG->forcelogin = true;
$CFG->enablewebservices = false;
$CFG->enablemobilewebservice = false;
$CFG->allowframembedding = false;
$CFG->preventscheduledtaskchanges = true;

require_once(__DIR__ . '/lib/setup.php');
