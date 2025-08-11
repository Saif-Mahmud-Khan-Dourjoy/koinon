<?php

global $db, $url_lang, $url, $request, $config;

const koinon_cms = true;

$access	= 4;
$rights = 11;
$module = 11;
require_once('includes/global.php');

$filename	=	'rotation_lists';
$dir		=	'lehre_general';
$subdir     =   'lehre_rotation';
$file_url   =   'Lehrverwaltung/Rotationslisten/Aufgaben/';

addConfigfiles();

$config['js'] .= '<script>

					$(document).ready(function(){
					    var lists = $("#change_assignment");
					    lists.on("click",".assign",function(){
							var mychair = $(this).attr("data-lid");
							var mytask = $(this).attr("data-taskid");
							$("#"+mychair).html(\'<a class="btn btn-success unassign" data-lid="\'+mychair + \'" data-taskid="\' + mytask + \'">Ja</a>\');
							$.ajax({url: "'.$url.'src/rotation_lists.php?org="+mytask+"&new=1&chair="+mychair, success: function(result){
								
							}});
						});
					    lists.on("click",".unassign",function(){
							var mychair = $(this).attr("data-lid");
							var mytask = $(this).attr("data-taskid");
							$("#"+mychair).html(\'<a class="btn btn-danger assign" data-lid="\'+mychair + \'" data-taskid="\' + mytask + \'">Nein</a>\');
							$.ajax({url: "'.$url.'src/rotation_lists.php?org="+mytask+"&new=0&chair="+mychair, success: function(result){
								
							}});
						});
					})
					</script>';


require_once('models/rotation/RotationListsModel.php');
require_once('views/rotation/RotationListsView.php');
require_once('controllers/rotation/RotationListsController.php');


$view = new RotationListsView();
$model = new RotationListsModel($db);
$controller = new RotationListsController($view, $model, $request);
$controller->handleRequest($request);
