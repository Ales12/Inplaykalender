<?php

// Disallow direct access to this file for security reasons
if (!defined("IN_MYBB")) {
    die("Direct initialization of this file is not allowed.");
}

// misc
$plugins->add_hook('misc_start', 'inplaycalendar_misc');

// global

$plugins->add_hook('global_intermediate', 'inplaycalendar_global');

//Newthread Hooks
$plugins->add_hook("newthread_start", "inplaycalendar_newscene");
$plugins->add_hook("newthread_do_newthread_end", "inplaycalendar_newscene_do");

// Thread editieren
$plugins->add_hook("editpost_end", "inplaycalendar_editscene");
$plugins->add_hook("editpost_do_editpost_end", "inplaycalendar_editscene_do");

// über den Kategorien
$plugins->add_hook("build_forumbits_forum", "inlaycalendar_build_forumbits_forum");

// modcp
$plugins->add_hook("modcp_nav", "inlaycalendar_modcp_nav");
$plugins->add_hook('modcp_start', 'inplaycalendar_modcp');

// ACP
$plugins->add_hook("admin_load", "inplaycalendar_manage_inplaycalendar");
$plugins->add_hook("admin_config_menu", "inplaycalendar_admin_config_menu");
$plugins->add_hook("admin_config_permissions", "inplaycalendar_admin_config_permissions");
$plugins->add_hook("admin_config_action_handler", "inplaycalendar_admin_config_action_handler");
$plugins->add_hook("admin_formcontainer_end", "inplaycalendar_usergroup_permission");
$plugins->add_hook("admin_user_groups_edit_commit", "inplaycalendar_usergroup_permission_commit");

// Alerts
if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
    $plugins->add_hook("global_start", "inplaycalendar_alerts");
}


function inplaycalendar_info()
{
    return array(
        "name"            => "Inplaykalender",
        "description"    => "Ein Inplaykalender, bei dem man zudem noch Events und auch Plots erstellen kann. Plots und werden übers ACP verwaltet, Events können auch User anlegen.",
        "website"        => "https://github.com/Ales12",
        "author"        => "Ales",
        "authorsite"    => "",
        "version"        => "1.0",
        "guid"             => "",
        "codename"        => "",
        "compatibility" => "*"
    );
}

function inplaycalendar_install()
{
    global $db, $template, $mybb, $cache;

    $db->query("CREATE TABLE `" . TABLE_PREFIX . "inplayevents` (
    `eid` int NOT NULL AUTO_INCREMENT,
    `eventname` varchar(500) NOT NULL,
    `eventplace` varchar(500) NOT NULL,
    `eventdatestart` varchar(500) NOT NULL,
    `eventdateend` varchar(500) NOT NULL,
    `eventdesc` text NOT NULL,
    `eventgroup` varchar(500) NOT NULL,
    `ok` int NOT NULL DEFAULT 0,
    `uid` int NOT NULL DEFAULT 0,
    PRIMARY KEY (`eid`)
) ENGINE=MyISAM" . $db->build_create_table_collation());

    $db->query("CREATE TABLE `" . TABLE_PREFIX . "inplayplots` (
    `pid` int NOT NULL AUTO_INCREMENT,
    `plotname` varchar(500) NOT NULL,
    `plotplace` varchar(500) NOT NULL,
    `plotdatestart` varchar(500) NOT NULL,
    `plotdateend` varchar(500) NOT NULL,
    `plotdesc` text NOT NULL,
    `plotgroup` varchar(500) NOT NULL,
    `active` int NOT NULL DEFAULT 1,
    PRIMARY KEY (`pid`)
) ENGINE=MyISAM" . $db->build_create_table_collation());

    $db->query("ALTER TABLE `" . TABLE_PREFIX . "threads` ADD `plotid` int(10) DEFAULT 0;");

    $db->add_column("usergroups", "canaddevent", "tinyint NOT NULL default '1'");
    $cache->update_usergroups();

    // Einstellungen
    $setting_group = array(
        'name' => 'inplaycalendar',
        'title' => 'Einstellungen für den Inplaykalender',
        'description' => 'Hier kannst du alles für den Inplaykalender einstellen.',
        'disporder' => 5, // The order your setting group will display
        'isdefault' => 0
    );

    $gid = $db->insert_query("settinggroups", $setting_group);

    $setting_array = array(
        // A text setting
        'ic_year' => array(
            'title' => 'Inplayjahr',
            'description' => 'Was ist das aktuelle Inplayjahr?:',
            'optionscode' => 'numeric',
            'value' => '2024', // Default
            'disporder' => 1
        ),
        // A select box
        'ic_newyear' => array(
            'title' => 'Jahreswechsel',
            'description' => 'Befinden wir uns beim Jahreswechsel:',
            'optionscode' => 'yesno',
            'value' => 0,
            'disporder' => 2
        ),
        // A yes/no boolean box
        'ic_secondyear' => array(
            'title' => 'Neues Jahr',
            'description' => 'In welches Jahr wird gewechselt?',
            'optionscode' => 'numeric',
            'value' => '2025',
            'disporder' => 3
        ),
        'ic_month' => array(
            'title' => 'Inplaymonate',
            'description' => 'Welche Monate werden bespielt? Gebe immer die Zahl des Monats an. Also 1 für Januar, 2 für Februar, 3 für März etc.',
            'optionscode' => "text",
            'value' => '1,2,3',
            'disporder' => 4
        ),
        'ic_birthday' => array(
            'title' => 'Geburtsdatum im Profilfeld',
            'description' => 'Wird ein Profilfeld für den Geburtstag genutzt? Wenn nein, wird der Mybb-Standard genutzt.',
            'optionscode' => 'yesno',
            'value' => 0,
            'disporder' => 5
        ),
        'ic_birthday_fid' => array(
            'title' => 'Profilfeld fürs Geburtsdatum',
            'description' => 'Füge hier das FID des Profilfeldes ein, in welches das Geburtsdatum kommt.',
            'optionscode' => 'text',
            'value' => 'fid5',
            'disporder' => 6
        ),
        'ic_birthday_format' => array(
            'title' => 'Geburtstagsformat?',
            'description' => 'In welchem Format wird der Geburtstag gespeichert?:',
            'optionscode' => "radio\n0=d.mm.yyyy\n1=d-mm-yyyy\n2=yyyy-mm-d",
            'value' => 0,
            'disporder' => 7
        ),
        'ic_show_indexcalendar' => array(
            'title' => 'Kalenderanzeige',
            'description' => 'Wo soll der Kalender angezeigt werden?:',
            'optionscode' => "radio\n0=Im Headerbereich\n1=Über Inplaykategorie",
            'value' => 0,
            'disporder' => 8
        ),
        'ic_indexcalendar' => array(
            'title' => 'Inplaykategorie',
            'description' => 'Wo soll der Kalender angezeigt werden?:',
            'optionscode' => "forumselectsingle",
            'value' => 0,
            'disporder' => 9
        ),
    );

    foreach ($setting_array as $name => $setting) {
        $setting['name'] = $name;
        $setting['gid'] = $gid;

        $db->insert_query('settings', $setting);
    }

    // Don't forget this!
    rebuild_settings();

    // templates

    $templategroup = array(
        "prefix" => "inplaycalendar",
        "title" => $db->escape_string("Inplaykalender"),
    );
    $db->insert_query("templategroups", $templategroup);

    $insert_array = array(
        'title' => 'inplaycalendar',
        'template' => $db->escape_string('<html>
<head>
<title>{$mybb->settings[\'bbname\']} - {$lang->ic_main}</title>
{$headerinclude}
</head>
<body>
{$header}
<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder">
<tr>
<td class="thead"><strong>{$inplaycalendartitle}</strong></td>
</tr>
<tr>
<td class="trow1"><div id="inplaycalendar">
	{$menu}
	{$yearoverview}
	<div class="ic_topheadline">{$lang->ic_legend}</div>
	<div class="ic_legend_flex">
		<div style="background: rgba(var(--inplayscenes),1);">{$lang->ic_scenes}</div>
		<div style="background: rgba(var(--birthday),1);">{$lang->ic_birthday}</div>
		<div style="background: rgba(var(--events),1);">{$lang->ic_events}</div>
		<div style="background: rgba(var(--plots),1);">{$lang->ic_plots}</div>
	</div>
	<div class="ic_monthrow" >
	{$inplay_month}
	</div>	</div></td>
</tr>
</table>
{$footer}
</body>
</html>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_addevent',
        'template' => $db->escape_string('<html>
<head>
<title>{$mybb->settings[\'bbname\']} - {$lang->ic_addevent}</title>
{$headerinclude}
</head>
<body>
{$header}
<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder">
<tr>
<td class="thead"><strong>{$lang->ic_addevent}</strong></td>
</tr>
<tr>
<td class="trow1">
	{$menu}
<form action="misc.php?action=addevent" method="post">
	<div class="addevent">
		<div class="eventname"><strong>{$lang->ic_eventname}</strong>
			<div class="smalltext">{$lang->ic_eventname_desc}</div></div>
  <div class="inputeventname">
		<input type="text" class="textbox" id="eventname" name="eventname" size="40" maxlength="1155">
		</div>
  <div class="place"><strong>{$lang->ic_eventplace}</strong>
			<div class="smalltext">{$lang->ic_eventplace_desc}</div></div>
  <div class="inputplace">		<input class="textbox" type="text" id="eventplace" name="eventplace" size="40" maxlength="1155" placeholder="Barcelona, London, ganz Europa etc."></div>
  <div class="startdate"><strong>{$lang->ic_eventstartdate}</strong>
			<div class="smalltext">{$lang->ic_eventstartdate_desc}</div></div>
  <div class="inputstartdate">		<input type="date" class="textbox" id="startdate" name="startdate" size="40" maxlength="1155" value="{$fristday}"></div>
  <div class="enddate"><strong>{$lang->ic_eventenddate}</strong>
			<div class="smalltext">{$lang->ic_eventenddate_desc}</div></div>
  <div class="inputenddate">		<input type="date" class="textbox" id="enddate" name="enddate" size="40" maxlength="1155" value="{$fristday}"></div>
  <div class="desc"><strong>{$lang->ic_eventdesc}</strong>
			<div class="smalltext">{$lang->ic_eventdesc_desc}</div></div>
  <div class="inputdesc">	<textarea class="textarea" name="eventdesc" id="eventdesc" rows="3" cols="60" style="width: 95%; height: 150px; padding: 5px; box-sizing:border-box;"></textarea></div>
  <div class="group"><strong>{$lang->ic_eventgroup}</strong>
			<div class="smalltext">{$lang->ic_eventgroup_group}</div></div>
  <div class="inputgroup"><input class="textbox" type="text" id="eventgroup" name="eventgroup" size="40" maxlength="1155" placeholder="Städte, Länder oder nur andere Gruppen..."></div>
  <div class="submit">	<input type="submit" name="submitevent" id="submitevent" value="{$lang->ic_addevent_send}" class="buttom"></div>
</div>
	</form>
	</td>
</tr>
</table>
{$footer}
</body>
</html>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_addeventmenu',
        'template' => $db->escape_string('<div class="ic_menu"><a href="misc.php?action=addevent">{$lang->ic_addevent}</a></div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_alert',
        'template' => $db->escape_string('<div class="red_alert">
	{$newevents}
</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_allevents',
        'template' => $db->escape_string('<html>
<head>
<title>{$mybb->settings[\'bbname\']} - {$lang->ic_showallevents}</title>
{$headerinclude}
</head>
<body>
{$header}
<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder">
<tr>
<td class="thead"><strong>{$lang->ic_showallevents} {$eventtitle}</strong></td>
</tr>
<tr>
<td class="trow1" valign="top">
	{$menu}
<div id="ic_allevents">
	<div class="ic_eventmenu">
		{$eventmenu}
	</div>
	<div class="ic_showevent">
		{$showevent}
	</div>
	</div>
	</td>
</tr>
</table>
{$footer}
</body>
</html>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_allplots',
        'template' => $db->escape_string('<html>
<head>
<title>{$mybb->settings[\'bbname\']} - {$lang->ic_showallplots}</title>
{$headerinclude}
</head>
<body>
{$header}
<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder">
<tr>
<td class="thead"><strong>{$lang->ic_showallplots} {$plottitle}</strong></td>
</tr>
<tr>
<td class="trow1" valign="top">
	{$menu}
<div id="ic_allplots">
	<div class="ic_plotmenu">
		{$plotmenu}
	</div>
	<div class="ic_showplot">
		{$showplot}
	</div>
	</div>
	</td>
</tr>
</table>
{$footer}
</body>
</html>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_birthday',
        'template' => $db->escape_string('<div class="ic_birthday">{$charaname} ({$charaage})</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_day',
        'template' => $db->escape_string('<div class="ic_day">
	{$day}
</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_day_popup',
        'template' => $db->escape_string('<div class="ic_day {$style}"><a onclick="$(\'#calendar_{$theday}\').modal({ fadeDuration: 250, keepelement: true, zIndex: (typeof modal_zindex !== \'undefined\' ? modal_zindex : 9999) }); return false;" style="cursor: pointer;"><b>{$day}</b></a>	<div class="modal" id="calendar_{$theday}" style="display: none;">
	<div class="ic_headline">{$today}</div>
	<strong>{$lang->ic_scenes}</strong>
	<div class="ic_popup_box">
		{$scenes}
	</div>
	<strong>{$lang->ic_events}</strong>
		<div class="ic_popup_box">
		{$inplayevents}
	</div>
	<strong>{$lang->ic_plots}</strong>
		<div class="ic_popup_box">
		{$inplayplots}
	</div>
	<strong>{$lang->ic_birthday}</strong>
		<div class="ic_popup_box">
		{$birthdaycharas}
	</div>
	</div></div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_event',
        'template' => $db->escape_string('<div class="ic_eventheadline">{$eventname}</div>
<div class="ic_eventdate">{$eventdate}</div>
<div class="ic_eventgroup">{$eventplace}</div>
<div class="ic_eventgroup">{$eventgroup}</div>

<div class="ic_eventdesc">
	{$eventdesc}
</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_eventmenu',
        'template' => $db->escape_string('<div class="ic_menu_headline"><strong>{$lang->ic_eventmenu}</strong></div>
{$addeventmenu}
<div class="ic_eventcat"><strong>{$lang->ic_eventcat}</strong></div>
{$eventmenu_bit}'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_eventmenu_bit',
        'template' => $db->escape_string('<div class="ic_menu"><a href="misc.php?action=allevents&eventid={$eventid}">{$eventname}</a></div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_events',
        'template' => $db->escape_string('<div class="ic_eventplotname">{$eventname}</div>
<div class="ic_eventplotplace">{$eventplace}</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_global',
        'template' => $db->escape_string('<div id="ic_globalinplaycalendar">
<div class="ic_globalheadline"><a href="misc.php?action=inplaycalendar"><strong>{$lang->ic_currentcalendar}</strong></a></div>
<div class="ic_globalgrid">
	{$inplay_month}
	</div></div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_inplayscenes',
        'template' => $db->escape_string('<div class="ic_inplayscenes">
	<div class="ic_scenetitle">{$scenetitle}</div>
	<div class="ic_scenecharas">{$scenecharas}</div>
	<div class="ic_sceneinfos">{$sceneinfos}</div>
</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_menu',
        'template' => $db->escape_string('<div class="ic_topheadline">{$lang->ic_menu}</div>
<div class="ic_nav_flex">
<div {$calendaractive}><a href="misc.php?action=inplaycalendar">{$lang->ic_main}</a></div>
	<div {$alleventsactive}><a href="misc.php?action=allevents">{$lang->ic_showevents}</a></div>
		<div {$allplotsactive}><a href="misc.php?action=allplots">{$lang->ic_showplots}</a></div>
</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_modcp',
        'template' => $db->escape_string('<html>
<head>
<title>{$mybb->settings[\'bbname\']} - {$lang->ic_modcp_events}</title>
{$headerinclude}
</head>
<body>
{$header}
<table width="100%" border="0" align="center">
<tr>
{$modcp_nav}
<td valign="top">
	<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder">
<tr>
<td class="thead"><strong>{$lang->ic_modcp_events}</strong></td>
</tr>
		<tr>
			<td class="trow1">
				{$openevents}
			</td>
		</tr>
	</table>
</td>
</tr>
</table>
{$footer}
</body>
</html>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_modcp_events',
        'template' => $db->escape_string('<table>
	<tr>
		<td class="tcat" colspan="2"><strong>{$eventname}</strong></td>
	</tr>
	<tr>
		<td class="trow1">
			<div>{$eventdate}</div>
			<div>{$eventgroup} {$eventplace}</div>
			{$eventdesc}
		</td>
		<td class="trow2" align="center"><form method="post" action="modcp.php?action=events">		
			<input type="hidden" name="eid" value="{$eid}">
			<input type="submit" name="acceptevent" id="acceptevent" value="{$lang->ic_modcp_accept_event}" class="buttom">			<br />	<br />
			<textarea class="textarea" name="reason" id="reason" rows="3" cols="60" style="width: 98%; height: 100px; padding: 5px; box-sizing:border-box;" placeholder="Begründe hier, weswegen der Event abgelehnt wurde"></textarea>
			<br />		<br />
	<input type="submit" name="denyevent" id="denyevent" value="{$lang->ic_modcp_deny_event}" class="buttom">
			</form>		
			
		</td>
	</tr>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_modcp_nav',
        'template' => $db->escape_string('	<tr>
		<td class="tcat tcat_menu tcat_collapse{$collapsedimg[\'modcpusers\']}">
			<div class="expcolimage"><img src="{$theme[\'imgdir\']}/collapse{$collapsedimg[\'modcpusers\']}.png" id="modcpusers_img" class="expander" alt="{$expaltext}" title="{$expaltext}" /></div>
			<div><span class="smalltext"><strong>{$lang->ic_modcp_top}</strong></span></div>
		</td>
	</tr>
	<tbody style="{$collapsed[\'modcpusers_e\']}" id="modcpusers_e">
<tr><td class="trow1 smalltext"><a href="modcp.php?action=events" class="modcp_nav_item modcp_nav_modqueue">{$lang->ic_modcp_nav}</a></td></tr>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_month',
        'template' => $db->escape_string('<div>
	<div class="ic_month">{$monthname}</div>
	<div class="ic_days">
		<div class="ic_top">{$lang->ic_monday}</div> 
		<div class="ic_top">{$lang->ic_tuesday}</div> 
		<div class="ic_top">{$lang->ic_wednesday}</div> 
		<div class="ic_top">{$lang->ic_thursday}</div> 
		<div class="ic_top">{$lang->ic_friday}</div> 
		<div class="ic_top">{$lang->ic_saturday}</div> 
		<div class="ic_top">{$lang->ic_sunday}</div>
		{$days}
	</div>
</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_plot',
        'template' => $db->escape_string('<div class="ic_plotheadline">{$plotname}</div>
<div class="ic_plotdate">{$plotdate}</div>
<div class="ic_plotgroup">{$plotplace}</div>
<div class="ic_plotgroup">{$plotgroup}</div>

<div class="ic_plotdesc">
	{$plotdesc}
</div>

<div class="ic_inplaytrackerheadline"><strong>{$lang->ic_plotscenes}</strong></div>
{$plotscenes}'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_plotmenu',
        'template' => $db->escape_string('<div class="ic_menu_headline"><strong>{$lang->ic_plotmenu}</strong></div>
<div class="ic_plotcat"><strong>{$lang->ic_plotcat_active}</strong></div>
{$plotmenu_active}
<div class="ic_plotcat"><strong>{$lang->ic_plotcat_noactive}</strong></div>
{$plotmenu_noactive}'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_plotmenu_bit',
        'template' => $db->escape_string('<div class="ic_menu"><a href="misc.php?action=allplots&plotid={$plotid}">{$plotname}</a></div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_plots',
        'template' => $db->escape_string('<div class="ic_eventplotname">{$plotname}</div>
<div class="ic_eventplotplace">{$plotplace}</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_scenes',
        'template' => $db->escape_string('<div class="ic_scenetitle">{$scenetitle}</div>
<div class="ic_sceneinfos">{$scenedate} || {$sceneplace}</div>
<div class="ic_scenecharas">{$scenecharas}</div>'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);

    $insert_array = array(
        'title' => 'inplaycalendar_welcome',
        'template' => $db->escape_string('<div class="ic_eventheadline">{$welcomeheadline}</div>
{$welcometext}'),
        'sid' => '-2',
        'version' => '',
        'dateline' => TIME_NOW
    );
    $db->insert_query("templates", $insert_array);
    //CSS einfügen
    $css = array(
        'name' => 'inplaycalendar.css',
        'tid' => 1,
        'attachedto' => '',
        "stylesheet" => ':root{
	--inplayscenes: 200, 221, 187;
	--birthday: 251, 223, 157;
	--events: 182, 226, 221;
	--plots: 251, 179, 157;
}

/*Allgemein*/
.ic_yearoverview{
	margin: 10px auto;
	font-size: 18px;	
	text-align: center;
}

.ic_monthrow{
	display: grid;
	grid-template-columns: repeat(2,48%);
	gap: 10px;
	justify-content: center;
}

.ic_month{
	text-align: center;
	background: #0f0f0f url(images/tcat.png) repeat-x;
	color: #fff;
	border-top: 1px solid #444;
	border-bottom: 1px solid #000;
	padding: 6px;
	font-size: 12px;
}

.ic_top{
	background: #efefef;
  color: #000;
  border-top: 1px solid #fff;
  border-bottom: 1px solid #ccc;
  padding: 5px;
	text-align: center;
}

.ic_days{
	display: grid;
	grid-template-columns: repeat(7, 1fr);
	grid-auto-rows: 35px;
	text-align: center;
}

.ic_day{
	box-sizing: border-box;

	height: 35px;
	width: 100%;

	display: flex;
	align-items: center;
	justify-content: center;

	padding: 0;
	line-height: 1;
}

.ic_headline{
	font-weight: bold;
font-size: 14px;
	text-align: center;
	padding: 5px 0;
}

.ic_popup_box{
	max-height: 100px;
	overflow: auto;
	margin: 5px auto;
}

.ic_eventplotname{
	font-size:12px;
	font-weight: bold;
}

.ic_eventplotplace{
	font-size: 10px;
	font-style: italic;
}

.ic_eventplotdesc{
	height: 100px;
	overflow: auto;
}

/*Hintergründe für die verschiedenen Ereignisse im Kalender*/

.ic_scenes{
	--bg: var(--inplayscenes);
	margin: 0;
}

 .ic_birthday{
	--bg: var(--birthday);
	 	margin: 0;
}

 .ic_events{
	--bg: var(--events);
	 	margin: 0;
}

.ic_plots{
	--bg: var(--plots);
		margin: 0;
}

.ic_topheadline{
	text-align: center;
	font-weight: bold;
	margin: 10px auto 5px auto;
	font-size: 18px;
}

.ic_legend_flex{
	display: flex;
	gap: 5px;
	margin: 5px auto 10px auto;
	justify-content: center;
	align-items: center;
}

.ic_legend_flex > div{
	margin: 0 5px;	
	padding: 5px 10px;
	font-size: 10px;
	text-transform: uppercase;
}

/*Navigation*/

.ic_nav_active{
	font-weight: bold;	
}

.ic_nav_flex{
		display: flex;
	gap: 10px;
	margin: 5px auto 10px auto;
	justify-content: center;
	align-items: center;
}

/*Event hinzufügen*/

.addevent {  
	display:flex;
	flex-wrap: wrap;
	gap: 5px;
	margin: auto;
	width: 80%;
}

.eventname { 
	width: 45%; 
	margin: 5px;
}

.inputeventname { 	width: 45%; 
	margin: 5px;}

.place {	width: 45%; 
	margin: 5px; }

.inputplace {  	width: 45%; 
	margin: 5px;}

.startdate {	width: 45%; 
	margin: 5px; }

.inputstartdate { 	width: 45%; 
	margin: 5px; }

.enddate {	width: 45%; 
	margin: 5px; }

.inputenddate {	width: 45%; 
	margin: 5px; }

.desc { width: 100%; }

.inputdesc {width: 100%;  }

.group {	width: 45%; 
	margin: 5px; }

.inputgroup {	width: 45%; 
	margin: 5px; }

.submit { width: 100%;
	text-align: center;}


/*alle Events*/

#ic_allevents{
 display: grid;
  grid-template-columns: 20% 1fr;
	gap: 5px;
	  align-items: start;
}

.ic_eventmenu{
	background: #fff;
  width: 100%;
  border: 1px solid #ccc;
  padding: 1px; 	
}

.ic_menu_headline{
		background: #0066a2 url(images/thead.png) top left repeat-x;
	color: #ffffff;
	border-bottom: 1px solid #263c30;
	padding: 8px;
}

#ic_allevents .ic_menu{
	background: #efefef;
  color: #999;
  border-top: 1px solid #fff;
  border-bottom: 1px solid #ccc;
  padding: 5px;
}

#ic_allevents .ic_showevent{
		padding: 10px;
	box-sizing: border-box;
}

.ic_eventheadline{
	font-size: 20px;
	text-align: center;
	font-weight: bold;
}

.ic_eventdate{
	font-size: 10px;
	text-align: center;
}

.ic_eventgroup{
		font-size: 10px;
	text-align: center;
}

.ic_eventdesc{
	padding: 10px;
	text-align: justify;
}

.ic_eventcat {
	background: #0f0f0f url(images/tcat.png) repeat-x;
	color: #fff;
	border-top: 1px solid #444;
	border-bottom: 1px solid #000;
	padding: 6px;
	font-size: 12px;
}

/*Plots*/
#ic_allplots{
 display: grid;
  grid-template-columns: 20% 1fr;
	gap: 5px;
	  align-items: start;
}

.ic_plotmenu{
	background: #fff;
  width: 100%;
  border: 1px solid #ccc;
  padding: 1px; 	
}

.ic_menu_headline{
		background: #0066a2 url(images/thead.png) top left repeat-x;
	color: #ffffff;
	border-bottom: 1px solid #263c30;
	padding: 8px;
}

#ic_allplots .ic_menu{
	background: #efefef;
  color: #999;
  border-top: 1px solid #fff;
  border-bottom: 1px solid #ccc;
  padding: 5px;
}

#ic_allplots .ic_showplot{
		padding: 10px;
	box-sizing: border-box;
}

.ic_plotheadline{
	font-size: 20px;
	text-align: center;
	font-weight: bold;
}

.ic_plotdate{
	font-size: 10px;
	text-align: center;
}

.ic_plotgroup{
		font-size: 10px;
	text-align: center;
}

.ic_plotdesc{
	padding: 10px;
	text-align: justify;
}

.ic_plotcat {
	background: #0f0f0f url(images/tcat.png) repeat-x;
	color: #fff;
	border-top: 1px solid #444;
	border-bottom: 1px solid #000;
	padding: 6px;
	font-size: 12px;
}

.ic_inplaytrackerheadline{
	background: #0f0f0f url(images/tcat.png) repeat-x;
	color: #fff;
	border-top: 1px solid #444;
	border-bottom: 1px solid #000;
	padding: 6px;
	font-size: 12px;
	margin-top: 10px;
}

.ic_noinplayscenes{
	margin: 5px;
	padding: 5px;
	box-sizing: border-box;
	text-align: center;
}

.ic_inplayscenes{
	margin: 5px;
	padding: 5px;
	box-sizing: border-box;
}

.ic_scenetitle{
	font-weight: bold;
	font-size: 13px;
}

.ic_scenecharas{
	font-size: 11px;	
}

.ic_sceneinfos{
	font-size: 9px;	
}

/*global*/
#ic_globalinplaycalendar{
	margin: 10px auto;	
	background: #fff;
  width: 100%;
  border: 1px solid #ccc;
  padding: 1px;
}
#ic_globalinplaycalendar .ic_globalheadline{
			background: #0066a2 url(images/thead.png) top left repeat-x;
	color: #ffffff;
	border-bottom: 1px solid #263c30;
	padding: 8px;
	border-top-left-radius: 6px;
  border-top-right-radius: 6px;
}

#ic_globalinplaycalendar .ic_globalheadline a:link {
	color: #ffffff;
	text-decoration: none;
}

#ic_globalinplaycalendar .ic_globalheadline a:visited {
	color: #ffffff;
	text-decoration: none;
}

#ic_globalinplaycalendar .ic_globalheadline a:hover,
#ic_globalinplaycalendar .ic_globalheadline a:active {
	color: #ffffff;
	text-decoration: underline;
}

#ic_globalinplaycalendar .ic_globalgrid{
	display: grid;
	grid-template-columns: repeat(3, 33%);
	gap: 5px;	
		background: #f5f5f5;
	border: 1px solid;
	border-color: #fff #ddd #ddd #fff;
}

/*modcp*/

.icp_modcp_form{
	display: flex;
	align-items: center;
}',
        'cachefile' => $db->escape_string(str_replace('/', '', 'inplaycalendar.css')),
        'lastmodified' => time()
    );

    require_once MYBB_ADMIN_DIR . "inc/functions_themes.php";

    $sid = $db->insert_query("themestylesheets", $css);
    $db->update_query("themestylesheets", array("cachefile" => "css.php?stylesheet=" . $sid), "sid = '" . $sid . "'", 1);

    $tids = $db->simple_select("themes", "tid");
    while ($theme = $db->fetch_array($tids)) {
        update_theme_stylesheet_list($theme['tid']);
    }

    // Don't forget this!
    rebuild_settings();
}

function inplaycalendar_is_installed()
{

    global $db;
    if ($db->table_exists("inplayevents")) {
        return true;
    }
    return false;
}

function inplaycalendar_uninstall()
{
    global $db;
    if ($db->table_exists("inplayevents")) {
        $db->drop_table("inplayevents");
    }
    if ($db->table_exists("inplayplots")) {
        $db->drop_table("inplayplots");
    }
    // Spalte wieder aus Usergruppe Tabelle entfernen
    if ($db->field_exists("canaddevent", "usergroups")) {
        $db->drop_column("usergroups", "canaddevent");
    }

    if ($db->field_exists("plotid", "threads")) {
        $db->drop_column("threads", "plotid");
    }


    $db->delete_query('settings', "name IN ('ic_year','ic_newyear','ic_secondyear','ic_birthday', 'ic_birthday_fid', 'ic_month', 'ic_birthday_format', 'ic_show_indexcalendar','ic_indexcalendar')");
    $db->delete_query('settinggroups', "name = 'inplaycalendar'");
    $db->delete_query("templates", "title LIKE '%inplaycalendar%'");
    // Don't forget this
    rebuild_settings();

    require_once MYBB_ADMIN_DIR . "inc/functions_themes.php";
    $db->delete_query("themestylesheets", "name = 'inplaycalendar.css'");
    $query = $db->simple_select("themes", "tid");
    while ($theme = $db->fetch_array($query)) {
        update_theme_stylesheet_list($theme['tid']);
        rebuild_settings();
    }

    // Don't forget this
    rebuild_settings();
}

function inplaycalendar_activate()
{
    global $db, $cache;
    if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
        $alertTypeManager = MybbStuff_MyAlerts_AlertTypeManager::getInstance();

        if (!$alertTypeManager) {
            $alertTypeManager = MybbStuff_MyAlerts_AlertTypeManager::createInstance($db, $cache);
        }

        $alertType = new MybbStuff_MyAlerts_Entity_AlertType();
        $alertType->setCode('myalerts_inplaycalendar_accept'); // The codename for your alert type. Can be any unique string.
        $alertType->setEnabled(true);
        $alertType->setCanBeUserDisabled(true);

        $alertTypeManager->add($alertType);
    }
    require MYBB_ROOT . "/inc/adminfunctions_templates.php";
    find_replace_templatesets("editpost", "#" . preg_quote('{$prefixselect}') . "#i", '{$prefixselect}{$inplaycalendar_plot}');
    find_replace_templatesets("forumbit_depth1_cat", "#" . preg_quote('<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder">') . "#i", '{$forum[\'calendar\']}<table border="0" cellspacing="{$theme[\'borderwidth\']}" cellpadding="{$theme[\'tablespace\']}" class="tborder">');
    find_replace_templatesets("header", "#" . preg_quote('<div class="wrapper">') . "#i", '<div class="wrapper">{$inplaycalendar_alert}');
    find_replace_templatesets("header", "#" . preg_quote('<navigation>') . "#i", '<navigation>{$inplaycalendar}');
    find_replace_templatesets("newthread", "#" . preg_quote('{$prefixselect}') . "#i", '{$prefixselect}{$inplaycalendar_plot}');
}

function inplaycalendar_deactivate()
{
    global $db, $cache;

    if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
        $alertTypeManager = MybbStuff_MyAlerts_AlertTypeManager::getInstance();

        if (!$alertTypeManager) {
            $alertTypeManager = MybbStuff_MyAlerts_AlertTypeManager::createInstance($db, $cache);
        }

        $alertTypeManager->deleteByCode('myalerts_inplaycalendar_accept');
    }
    require MYBB_ROOT . "/inc/adminfunctions_templates.php";
    find_replace_templatesets("editpost", "#" . preg_quote('{$inplaycalendar_plot}') . "#i", '', 0);
    find_replace_templatesets("forumbit_depth1_cat", "#" . preg_quote('{$forum[\'calendar\']}') . "#i", '', 0);
    find_replace_templatesets("header", "#" . preg_quote('{$inplaycalendar_alert}') . "#i", '', 0);
    find_replace_templatesets("header", "#" . preg_quote('{$inplaycalendar}') . "#i", '', 0);
    find_replace_templatesets("newthread", "#" . preg_quote('{$inplaycalendar_plot}') . "#i", '', 0);
}

// ADMIN-CP PEEKER
$plugins->add_hook('admin_config_settings_change', 'inplaycalendar_settings_change');
$plugins->add_hook('admin_settings_print_peekers', 'inplaycalendar_settings_peek');
function inplaycalendar_settings_change()
{
    global $db, $mybb, $inplaycalendar_settings_peeker;

    $result = $db->simple_select('settinggroups', 'gid', "name='inplaycalendar'", array("limit" => 1));
    $group = $db->fetch_array($result);
    $inplaycalendar_settings_peeker = ($mybb->input['gid'] == $group['gid']) && ($mybb->request_method != 'post');
}
function inplaycalendar_settings_peek(&$peekers)
{
    global $mybb, $inplaycalendar_settings_peeker;

    if ($inplaycalendar_settings_peeker) {
        $peekers[] = 'new Peeker($(".setting_ic_newyear"), $("#row_setting_ic_secondyear"),/1/,true)';
        $peekers[] = 'new Peeker($(".setting_ic_birthday"), $("#row_setting_ic_birthday_fid"),/1/,true)';
        $peekers[] = 'new Peeker($(".setting_ic_birthday"), $("#row_setting_ic_birthday_format"),/1/,true)';
        $peekers[] = 'new Peeker($(".setting_ic_show_indexcalendar"), $("#row_setting_ic_indexcalendar"),/1/,true)';
    }
}

// Gruppenbearbeitung
$plugins->add_hook("admin_formcontainer_end", "inplaycalendar_usergroup_permission");
$plugins->add_hook("admin_user_groups_edit_commit", "inplaycalendar_usergroup_permission_commit");
function inplaycalendar_usergroup_permission()
{
    global $mybb, $lang, $form, $form_container, $run_module;
    $lang->load('inplaycalendar');
    if ($run_module == 'user' && !empty($form_container->_title) & !empty($lang->misc) & $form_container->_title == $lang->misc) {
        $inplaycalendar_options = array(
            $form->generate_check_box('canaddevent', 1, $lang->inplaycalendar_canaddevent, array("checked" => $mybb->input['canaddevent'])),
        );
        $form_container->output_row($lang->inplaycalendar_settingseventadd, "", "<div class=\"group_settings_bit\">" . implode("</div><div class=\"group_settings_bit\">", $inplaycalendar_options) . "</div>");
    }
}

function inplaycalendar_usergroup_permission_commit()
{
    global $db, $mybb, $updated_group;
    $updated_group['canaddevent'] = $mybb->get_input('canaddevent', MyBB::INPUT_INT);
}


// Komplette Inplaykalenderübersicht
function inplaycalendar_misc()
{
    global $mybb, $templates, $lang, $header, $headerinclude, $footer, $db, $parser, $style, $eventmenu_bit, $plotmenu, $firstday;
    $lang->load('inplaycalendar');


    $newyear = $mybb->settings['ic_newyear'];
    $inplayyear = $mybb->settings['ic_year'];
    $secondyear = $mybb->settings['ic_secondyear'];
    $whichbirthday = $mybb->settings['ic_birthday'];
    $birthdayfid = $mybb->settings['ic_birthday_fid'];
    $inplayinplayscenes = $mybb->settings['ipt_inplay_id'];
    $archiveinplayscenes = $mybb->settings['ipt_archive_id'];
    $birthdayformat = $mybb->settings['ic_birthday_format'];

    require_once MYBB_ROOT . "inc/class_parser.php";
    $parser = new postParser;

    $options = array(
        "allow_html" => 1,
        "allow_mycode" => 1,
        "allow_smilies" => 1,
        "allow_imgcode" => 1,
        "filter_badwords" => 0,
        "nl2br" => 1,
        "allow_videocode" => 0
    );

    if ($mybb->get_input('action') == 'inplaycalendar') {

        $yearoverview = "";
        if ($newyear  == 1) {
            $yearoverview = $lang->sprintf($lang->ic_yearoverview, $inplayyear, $secondyear);
            if (!empty($mybb->input['year'])) {
                $inplayyear = $mybb->input['year'];
            }
        }
        // Do something, for example I'll create a page using the hello_world_template
        $inplaycalendartitle = $lang->sprintf($lang->ic_inplaycalendaryear, $inplayyear);
        // Add a breadcrumb
        add_breadcrumb($inplaycalendartitle, "misc.php?action=inplaycalendar");

        $montharray = array("1" => $lang->ic_january, "2" => $lang->ic_february, "3" => $lang->ic_march, "4" => $lang->ic_april, "5" => $lang->ic_may, "6" => $lang->ic_june, "7" => $lang->ic_july, "8" => $lang->ic_august, "9" => $lang->ic_september, "10" => $lang->ic_october, "11" => $lang->ic_november, "12" => $lang->ic_december,);

        foreach ($montharray as $month => $monthname) {
            $countdays = 0;
            $days = "";
            $birthdaycharas = "";
            $scenes = "";
            $inplayevents  = "";
            $birthdaycharas = "";
            $inplayplots = "";
            $today = "";

            // einmal alle Monate und die korrekte Anzahl an Tagen generieren
            $countdays = cal_days_in_month(CAL_GREGORIAN, $month, $inplayyear);

            // Monat zweistellig formatieren
            $monthcount = sprintf('%02d', $month);

            // Wochentag des ersten Monatstages ermitteln
            // Montag = 1, Sonntag = 7
            $firstweekday = (int)date(
                'N',
                strtotime("$inplayyear-$monthcount-01")
            );

            // Leere DIVs für die Tage vor dem Monat erzeugen
            for ($i = 1; $i < $firstweekday; $i++) {
                $days .= '<div class="calendar-day empty"></div>';
            }

            // Alle Tage des Monats durchlaufen
            for ($day = 1; $day <= $countdays; $day++) {
                // um zu untersheiden, ob ein Ereignis (Szene, Event, Plot oder Geburtstag) ist und somit mit Pop up ist, oder nur eine Normale Zahl ist.
                $status = "false";
                // der Tag soll immer zweistellig sein. Wenn nicht, dann setz eine 0 davor.
                $daycount = sprintf('%02d', $day);

                // generiere ID für das Pop up :D muss klar definiert sein, deswegen diese zusammensetzung
                $theday = $day . $month . $inplayyear;

                // Inplaydatum zusammensetzen, um es vergleichen zu können
                $inplaydate = $inplayyear . "-" . $monthcount . "-" . $daycount;
                // bau die Styleklasse
                $style = "";
                $inplayscenes = "";
                $birthday = "";
                $events = "";
                $plots = "";

                // Szenen ziehen
                $get_inplayscenes = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "threads t
                    LEFT JOIN " . TABLE_PREFIX . "forums f
                    on (t.fid = f.fid)
                   where t.date = '{$inplaydate}'
                     and t.visible = 1
                     order by t.subject ASC
            ");

                while ($scene = $db->fetch_array($get_inplayscenes)) {
                    $scenetitle = "";
                    $scenedate = "";
                    $sceneplace = "";
                    $scenecharas = "";
                    if (!empty($scene)) {
                        $scenetitle = "<a href='showthread.php?tid={$scene['tid']}'>" . $scene['subject'] . "</a>";
                        $scenedate = date("d.m.Y", strtotime($scene['date']));
                        $sceneplace = $scene['place'];
                        $get_charas = explode(",", $scene['charas']);
                        $charalist = array();
                        foreach ($get_charas as $chara) {
                            $chara = $db->escape_string($chara);
                            $chara_query = $db->simple_select("users", "*", "username ='$chara'");
                            $get_chara = $db->fetch_array($chara_query);
                            if (!empty($get_chara)) {
                                $username = format_name($get_chara['username'], $get_chara['usergroup'], $get_chara['displaygroup']);
                                $chara = build_profile_link($username, $get_chara['uid']);
                            }

                            array_push($charalist, $chara);
                        }

                        //lasst uns die Charas wieder zusammenkleben :D
                        $scenecharas = implode(" • ", $charalist);
                        eval('$scenes .= "' . $templates->get('inplaycalendar_scenes') . '";');
                        $status = "true";
                        $inplayscenes = "ic_scenes";
                    }
                }

                // geburtstage

                $lastday = $day . "." . $month . "." . $inplayyear;
                $inplay = new DateTime($lastday);

                // auslesen Geburtstagsfeld
                if ($whichbirthday == 0) {
                    $birthdate = $day . "-" . $month;
                    $get_birthday = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "users
                WHERE birthday like '{$birthdate}-%'
                ORDER BY username ASC
                ");

                    while ($chara = $db->fetch_array($get_birthday)) {

                        $charaage = 0;
                        $charaname = "";

                        $username = format_name($chara['username'], $chara['usergroup'], $chara['displaygroup']);
                        $charaname = build_profile_link($username, $chara['uid']);

                        if (!empty($chara['birthday'])) {

                            $explode_birthday = explode("-", $chara['birthday']);

                            // nun ist jeder Part vom Geburtstag ein eigener Array eingetrag. Jetzt zieh ich sie mir einzeln. Arrays beginnen immer bei 0, weswegen die erste Position die 0 ist.
                            $birth_day = $explode_birthday[0];
                            $birth_month = $explode_birthday[1];
                            $birth_year = $explode_birthday[2];



                            $birth_year_count = strlen($birth_year);

                            // dann gucken wir mal, ob das Geburtsjahr 4 Ziffern hat, sonst müssen wir auffüllen.
                            if ($birth_year_count < 4) {
                                $zero = "";
                                for ($i = $birth_year_count; $i <= 3; $i++) {
                                    $zero = "0";
                                }
                                $birthyear = $zero . $birth_year;
                            } else {
                                $birthyear = $birth_year;
                            }

                            // wir formatieren Geburtstag neu :) und berechnen den Geburtstag daraus.

                            $charabirthday = new DateTime($birth_day . "." . $birth_month . "." . $birthyear);
                            $interval = $inplay->diff($charabirthday);
                            $charaage = $interval->format("%Y Jahre");
                        }
                        eval('$birthdaycharas .= "' . $templates->get('inplaycalendar_birthday') . '";');
                        if ($status != "true") {
                            $status = "true";
                        }
                        $birthday = "ic_birthday";
                    }
                }
                // auslesen aus Profilfeld
                elseif ($whichbirthday == 1) {
                    $birthdate = sprintf('%02d', $day) . "-" . sprintf('%02d', $month);
                    $birthdate2 = sprintf('%02d', $day) . "." . sprintf('%02d', $month);
                    $birthdate3 = sprintf('%02d', $month) . "-" . sprintf('%02d', $day);

                    if ($birthdayformat == 0) {
                        // Geburtstagsformat dd.mm.yyyy
                        $get_birthday = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "users u
                LEFT JOIN " . TABLE_PREFIX . "userfields uf
                on (u.uid = uf.ufid)
                WHERE {$birthdayfid} like '{$birthdate2}.%'
                ORDER BY username ASC
                ");
                    } elseif ($birthdayformat == 1) {
                        // Geburtstagsformat dd-mm-yyyy
                        $get_birthday = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "users u
                LEFT JOIN " . TABLE_PREFIX . "userfields uf
                on (u.uid = uf.ufid)
                WHERE {$birthdayfid} like '{$birthdate}-%'
                ORDER BY username ASC
                ");
                    } elseif ($birthdayformat == 2) {

                        // Geburtstagsformat yyyy-mm-dd
                        $get_birthday = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "users u
                LEFT JOIN " . TABLE_PREFIX . "userfields uf
                on (u.uid = uf.ufid)
                WHERE {$birthdayfid} like '%-{$birthdate3}'
                ORDER BY username ASC
                ");
                    }


                    while ($chara = $db->fetch_array($get_birthday)) {

                        $charaage = 0;
                        $charaname = "";

                        $username = format_name($chara['username'], $chara['usergroup'], $chara['displaygroup']);
                        $charaname = build_profile_link($username, $chara['uid']);

                        if (!empty($chara[$birthdayfid])) {

                            if ($birthdayformat == 0) {
                                // Geburtstagsformat dd.mm.yyyy
                                $explode_birthday = explode(".", $chara[$birthdayfid]);

                                // nun ist jeder Part vom Geburtstag ein eigener Arrayeintrag. Jetzt zieh ich sie mir einzeln. Arrays beginnen immer bei 0, weswegen die erste Position die 0 ist.
                                $birth_day = $explode_birthday[0];
                                $birth_month = $explode_birthday[1];
                                $birth_year = $explode_birthday[2];
                            } elseif ($birthdayformat == 1) {
                                // Geburtstagsformat dd-mm-yyyy
                                $explode_birthday = explode("-", $chara[$birthdayfid]);

                                // nun ist jeder Part vom Geburtstag ein eigener Arrayeintrag. Jetzt zieh ich sie mir einzeln. Arrays beginnen immer bei 0, weswegen die erste Position die 0 ist.
                                $birth_day = $explode_birthday[0];
                                $birth_month = $explode_birthday[1];
                                $birth_year = $explode_birthday[2];
                            } elseif ($birthdayformat == 2) {

                                // Geburtstagsformat yyyy-mm-dd
                                $explode_birthday = explode("-", $chara[$birthdayfid]);

                                // nun ist jeder Part vom Geburtstag ein eigener Arrayeintrag. Jetzt zieh ich sie mir einzeln. Arrays beginnen immer bei 0, weswegen die erste Position die 0 ist.
                                $birth_day = $explode_birthday[2];
                                $birth_month = $explode_birthday[1];
                                $birth_year = $explode_birthday[0];
                            }

                            $birth_year_count = strlen($birth_year);

                            // dann gucken wir mal, ob das Geburtsjahr 4 Ziffern hat, sonst müssen wir auffüllen.
                            if ($birth_year_count < 4) {
                                $zero = "";
                                for ($i = $birth_year_count; $i <= 3; $i++) {
                                    $zero = "0";
                                }
                                $birthyear = $zero . $birth_year;
                            } else {
                                $birthyear = $birth_year;
                            }

                            // wir formatieren Geburtstag neu :) und berechnen den Geburtstag daraus.

                            $charabirthday = new DateTime($birth_day . "." . $birth_month . "." . $birthyear);
                            $interval = $inplay->diff($charabirthday);
                            $charaage = $interval->format("%Y Jahre");
                        }
                        eval('$birthdaycharas .= "' . $templates->get('inplaycalendar_birthday') . '";');
                        if ($status != "true") {
                            $status = "true";
                        }
                        $birthday = "ic_birthday";
                    }
                }

                // events anzeigen

                $inplaydate = $db->escape_string($inplaydate);

                $get_events = $db->query("
                        SELECT *
                        FROM " . TABLE_PREFIX . "inplayevents
                        WHERE '{$inplaydate}' BETWEEN eventdatestart AND eventdateend
                        and ok != 0
                    ");

                while ($event = $db->fetch_array($get_events)) {
                    $eventname = "";
                    $eventplace = "";
                    $inplayevents = "";

                    $eventname = $event['eventname'];
                    $eventplace = $lang->sprintf($lang->ic_eventplotplace, $event['eventplace']);

                    eval('$inplayevents .= "' . $templates->get('inplaycalendar_events') . '";');

                    if ($status != "true") {
                        $status = "true";
                    }

                    $events = "ic_events";
                }

                $get_plots = $db->query("
                        SELECT *
                        FROM " . TABLE_PREFIX . "inplayplots
                        WHERE '{$inplaydate}' BETWEEN plotdatestart AND plotdateend
                    ");

                while ($plot = $db->fetch_array($get_plots)) {
                    $plotname = "";
                    $plotplace = "";
                    $inplayplots = "";

                    $plotname = $plot['plotname'];
                    $plotplace = $lang->sprintf($lang->ic_eventplotplace, $plot['plotplace']);

                    eval('$inplayplots .= "' . $templates->get('inplaycalendar_plots') . '";');

                    if ($status != "true") {
                        $status = "true";
                    }

                    $plots = "ic_plots";
                }


                // aktuelle Datum
                $today = $daycount . "." . $monthcount . "." . $inplayyear;



                $style = $birthday . " " . $inplayscenes . " " . $plots . " " . $events;

                if ($status == "true") {
                    eval('$days .= "' . $templates->get('inplaycalendar_day_popup') . '";');
                } else {
                    eval('$days .= "' . $templates->get('inplaycalendar_day') . '";');
                }
            }

            eval('$inplay_month  .= "' . $templates->get('inplaycalendar_month') . '";');
        }


        $allplotsactive = "";
        $calendaractive = "class='ic_nav_active'";
        $alleventsactive = "";

        eval("\$menu = \"" . $templates->get("inplaycalendar_menu") . "\";");
        eval("\$page = \"" . $templates->get("inplaycalendar") . "\";");
        output_page($page);
    }

    // show all Events

    if ($mybb->get_input('action') == 'allevents') {

        // Add a breadcrumb
        add_breadcrumb($lang->ic_showallevents, "misc.php?action=allevents");

        $get_menu = $db->query("SELECT *
        FROM " . TABLE_PREFIX . "inplayevents
        where ok = 1
        order by eventdatestart ASC
        ");

        while ($row = $db->fetch_array($get_menu)) {
            $eventid = 0;
            $eventname = "";

            $eventid = $row['eid'];
            $eventname = $row['eventname'];
            eval("\$eventmenu_bit.= \"" . $templates->get("inplaycalendar_eventmenu_bit") . "\";");
        }


        if ($mybb->usergroup['canaddevent'] != 0 && $mybb->user['uid'] != 0) {
            eval("\$addeventmenu = \"" . $templates->get("inplaycalendar_addeventmenu") . "\";");
        }

        eval("\$eventmenu = \"" . $templates->get("inplaycalendar_eventmenu") . "\";");


        if ($mybb->get_input('eventid') == '') {
            $welcomeheadline = "";
            $welcometext = "";

            $welcomeheadline = $lang->ic_showallevents;
            $welcometext = $lang->ic_welcomeevents;
            eval("\$showevent = \"" . $templates->get("inplaycalendar_welcome") . "\";");
        } else {

            $eventid = $mybb->get_input('eventid');

            $get_event = $db->query("SELECT *
              FROM " . TABLE_PREFIX . "inplayevents
        where ok = 1
        AND eid = '{$eventid}'
        ");

            $row = $db->fetch_array($get_event);
            $eventname = "";
            $eventdate = "";
            $eventdesc = "";
            $eventstart = "";
            $eventend = "";
            $eventgroup = "";
            $eventplace = "";
            $eventtitle = "";

            $eventstart = date("d.m.Y", strtotime($row['eventdatestart']));
            $eventend = date("d.m.Y", strtotime($row['eventdateend']));

            $eventname = $row['eventname'];
            $eventdate = $lang->sprintf($lang->ic_eventdate, $eventstart, $eventend);
            $eventgroup = $lang->sprintf($lang->ic_eventshowgroup, $row['eventgroup']);
            $eventplace = $lang->sprintf($lang->ic_eventshowplace, $row['eventplace']);
            $eventdesc = html_entity_decode($parser->parse_message($row['eventdesc'], $options));

            $eventtitle = $lang->sprintf($lang->ic_eventtitle, $eventname);

            eval("\$showevent = \"" . $templates->get("inplaycalendar_event") . "\";");
        }

        $allplotsactive = "";
        $calendaractive = "";
        $alleventsactive = "class='ic_nav_active'";
        eval("\$menu = \"" . $templates->get("inplaycalendar_menu") . "\";");
        eval("\$page = \"" . $templates->get("inplaycalendar_allevents") . "\";");
        output_page($page);
    }

    if ($mybb->get_input('action') == 'addevent') {
        if ($mybb->usergroup['canaddevent'] == 0 && $mybb->user['uid'] == 0) {
            error_no_permission();
        }


        // Add a breadcrumb
        add_breadcrumb($lang->ic_addevent, "misc.php?action=addevent");

        $all_activemonth = $mybb->settings['ic_month'];
        $firstmonth = array_map('trim', explode(',', $all_activemonth));

        $fristday = $inplayyear . "-" . sprintf('%02d', $firstmonth[0]) . "-01";

        if (isset($_POST['submitevent'])) {

            $new_event = array(
                "eventname" => $db->escape_string($_POST['eventname']),
                "eventplace" =>  $db->escape_string($_POST['eventplace']),
                "eventdatestart" => $_POST['startdate'],
                "eventdateend" => $_POST['enddate'],
                "eventdesc" => $db->escape_string($_POST['eventdesc']),
                "eventgroup" =>  $db->escape_string($_POST['eventgroup']),
                "uid" => $mybb->user['uid']
            );

            $db->insert_query("inplayevents", $new_event);
            redirect("misc.php?action=addevent");
        }

        eval("\$menu = \"" . $templates->get("inplaycalendar_menu") . "\";");
        eval("\$page = \"" . $templates->get("inplaycalendar_addevent") . "\";");
        output_page($page);
    }

    if ($mybb->get_input('action') == 'allplots') {

        // Add a breadcrumb
        add_breadcrumb($lang->ic_showallplots, "misc.php?action=allplots");

        $get_menu = $db->query("SELECT *
        FROM " . TABLE_PREFIX . "inplayplots
        order by plotdatestart ASC
        ");

        while ($row = $db->fetch_array($get_menu)) {
            $plotid = 0;
            $plotname = "";
            $plotid = $row['pid'];
            $plotname = $row['plotname'];
            if ($row['active'] == 1) {
                eval("\$plotmenu_active.= \"" . $templates->get("inplaycalendar_plotmenu_bit") . "\";");
            } elseif ($row['active'] == 0) {
                eval("\$plotmenu_noactive.= \"" . $templates->get("inplaycalendar_plotmenu_bit") . "\";");
            }
        }
        eval("\$plotmenu = \"" . $templates->get("inplaycalendar_plotmenu") . "\";");
        if ($mybb->get_input('plotid') == '') {
            $welcomeheadline = "";
            $welcometext = "";

            $welcomeheadline = $lang->ic_showallplots;
            $welcometext = $lang->ic_welcomeplots;
            eval("\$showplot = \"" . $templates->get("inplaycalendar_welcome") . "\";");
        } else {

            $plotid = $mybb->get_input('plotid');

            $get_plot = $db->query("SELECT *
              FROM " . TABLE_PREFIX . "inplayplots
        where pid = '{$plotid}'
        ");

            $row = $db->fetch_array($get_plot);
            $plotname = "";
            $plotdate = "";
            $plotdesc = "";
            $plotstart = "";
            $plotend = "";
            $plotgroup = "";
            $plotplace = "";
            $plottitle = "";

            $plotstart = date("d.m.Y", strtotime($row['plotdatestart']));
            $plotend = date("d.m.Y", strtotime($row['plotdateend']));

            $plotname = $row['plotname'];
            $plotdate = $lang->sprintf($lang->ic_plotdate, $plotstart, $plotend);
            $plotgroup = $lang->sprintf($lang->ic_plotshowgroup, $row['plotgroup']);
            $plotplace = $lang->sprintf($lang->ic_plotshowplace, $row['plotplace']);
            $plotdesc = html_entity_decode($parser->parse_message($row['plotdesc'], $options));

            $plottitle = $lang->sprintf($lang->ic_plottitle, $plotname);

            $get_scenes = $db->query("SELECT *
            FROM " . TABLE_PREFIX . "threads t
            where plotid = '{$plotid}'
            ");


            if ($db->num_rows($get_scenes) == 0) {
                $plotscenes = $lang->ic_noscenes;
            } else {
                while ($scene = $db->fetch_array($get_scenes)) {
                    $scenetitle = "";
                    $scenecharas = "";
                    $sceneinfos = "";

                    $tid = $scene['tid'];
                    $scenetitle = "<a href='showthread.php?tid={$tid}'>{$scene['subject']}</a>";

                    $get_charas = explode(",", $scene['charas']);
                    // Charakter bisschen hübsch machen
                    $charalist = array();
                    foreach ($get_charas as $chara) {
                        $chara = $db->escape_string($chara);
                        $chara_query = $db->simple_select("users", "*", "username ='$chara'");
                        $charaktername = $db->fetch_array($chara_query);
                        if (!empty($charaktername)) {
                            $username = format_name($charaktername['username'], $charaktername['usergroup'], $charaktername['displaygroup']);
                            $chara = build_profile_link($username, $charaktername['uid']);
                        } else {
                            $chara = $chara;
                        }
                        array_push($charalist, $chara);
                    }

                    //lasst uns die Charas wieder zusammenkleben :D
                    $scenecharas = implode(" • ", $charalist);

                    $scenedate = date("d.m.Y", strtotime($scene['date']));
                    $sceneplace = $scene['place'];

                    $sceneinfos = $lang->sprintf($lang->ic_sceneinfos, $scenedate, $sceneplace);

                    eval("\$plotscenes .= \"" . $templates->get("inplaycalendar_inplayscenes") . "\";");
                }
            }


            eval("\$showplot = \"" . $templates->get("inplaycalendar_plot") . "\";");
        }

        $allplotsactive = "class='ic_nav_active'";
        $calendaractive = "";
        $alleventsactive = "";
        eval("\$menu = \"" . $templates->get("inplaycalendar_menu") . "\";");
        eval("\$page = \"" . $templates->get("inplaycalendar_allplots") . "\";");
        output_page($page);
    }
}

// global


function inplaycalendar_global()
{
    global $db, $mybb, $templates, $lang, $inplaycalendar, $inplaycalendar_index, $inplaycalendar_alert;
    $lang->load('inplaycalendar');
    $all_activemonth = $mybb->settings['ic_month'];
    $newyear = $mybb->settings['ic_newyear'];
    $inplayyear = $mybb->settings['ic_year'];
    $secondyear = $mybb->settings['ic_secondyear'];
    $whichbirthday = $mybb->settings['ic_birthday'];
    $birthdayfid = $mybb->settings['ic_birthday_fid'];
    $birthdayformat = $mybb->settings['ic_birthday_format'];

    $activemontharray = array_map('trim', explode(',', $all_activemonth));

    $montharray = array("1" => $lang->ic_january, "2" => $lang->ic_february, "3" => $lang->ic_march, "4" => $lang->ic_april, "5" => $lang->ic_may, "6" => $lang->ic_june, "7" => $lang->ic_july, "8" => $lang->ic_august, "9" => $lang->ic_september, "10" => $lang->ic_october, "11" => $lang->ic_november, "12" => $lang->ic_december,);

    $activemontharray = array_map('trim', explode(',', $all_activemonth));

    foreach ($activemontharray as $month) {


        // Welches Jahr gehört zu diesem Monat?
        if ($newyear == 1 && $month < $activemontharray[0]) {
            $inplayyear = $secondyear;
        }

        // Monatstext holen
        $monthname = $montharray[$month] . " " . $inplayyear;

        $countdays = cal_days_in_month(CAL_GREGORIAN, $month, $inplayyear);
        $days = "";
        $birthdaycharas = "";
        $scenes = "";
        $inplayevents  = "";
        $birthdaycharas = "";
        $inplayplots = "";
        $today = "";
        // der Monat soll immer zweistellig sein, wenn er das nicht ist, setz bitte eine 0 davor.
        $monthcount = sprintf('%02d', $month);
        $firstweekday = (int)date(
            'N',
            strtotime("$inplayyear-$monthcount-01")
        );

        // Leere DIVs vor dem ersten Tag erzeugen
        $days = "";

        for ($i = 1; $i < $firstweekday; $i++) {
            $days .= '<div class="calendar-day empty"></div>';
        }


        for ($day = 1; $day < $countdays; $day++) {
            // um zu untersheiden, ob ein Ereignis (Szene, Event, Plot oder Geburtstag) ist und somit mit Pop up ist, oder nur eine Normale Zahl ist.
            $status = "false";
            // der Tag soll immer zweistellig sein. Wenn nicht, dann setz eine 0 davor.
            $daycount = sprintf('%02d', $day);

            // generiere ID für das Pop up :D muss klar definiert sein, deswegen diese zusammensetzung
            $theday = $day . $month . $inplayyear;

            // Inplaydatum zusammensetzen, um es vergleichen zu können
            $inplaydate = $inplayyear . "-" . $monthcount . "-" . $daycount;
            // bau die Styleklasse
            $style = "";
            $inplayscenes = "";
            $birthday = "";
            $events = "";
            $plots = "";

            // Szenen ziehen
            $get_inplayscenes = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "threads t
                    LEFT JOIN " . TABLE_PREFIX . "forums f
                    on (t.fid = f.fid)
                   where t.date = '{$inplaydate}'
                     and t.visible = 1
                     order by t.subject ASC
            ");

            while ($scene = $db->fetch_array($get_inplayscenes)) {
                $scenetitle = "";
                $scenedate = "";
                $sceneplace = "";
                $scenecharas = "";
                if (!empty($scene)) {
                    $scenetitle = "<a href='showthread.php?tid={$scene['tid']}'>" . $scene['subject'] . "</a>";
                    $scenedate = date("d.m.Y", strtotime($scene['date']));
                    $sceneplace = $scene['place'];
                    $get_charas = explode(",", $scene['charas']);
                    $charalist = array();
                    foreach ($get_charas as $chara) {
                        $chara = $db->escape_string($chara);
                        $chara_query = $db->simple_select("users", "*", "username ='$chara'");
                        $get_chara = $db->fetch_array($chara_query);
                        if (!empty($get_chara)) {
                            $username = format_name($get_chara['username'], $get_chara['usergroup'], $get_chara['displaygroup']);
                            $chara = build_profile_link($username, $get_chara['uid']);
                        }

                        array_push($charalist, $chara);
                    }

                    //lasst uns die Charas wieder zusammenkleben :D
                    $scenecharas = implode(" • ", $charalist);
                    eval('$scenes .= "' . $templates->get('inplaycalendar_scenes') . '";');
                    $status = "true";
                    $inplayscenes = "ic_scenes";
                }
            }

            // geburtstage

            $lastday = $day . "." . $month . "." . $inplayyear;
            $inplay = new DateTime($lastday);

            // auslesen Geburtstagsfeld
            if ($whichbirthday == 0) {
                $birthdate = $day . "-" . $month;
                $get_birthday = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "users
                WHERE birthday like '{$birthdate}-%'
                ORDER BY username ASC
                ");

                while ($chara = $db->fetch_array($get_birthday)) {

                    $charaage = 0;
                    $charaname = "";

                    $username = format_name($chara['username'], $chara['usergroup'], $chara['displaygroup']);
                    $charaname = build_profile_link($username, $chara['uid']);

                    if (!empty($chara['birthday'])) {

                        $explode_birthday = explode("-", $chara['birthday']);

                        // nun ist jeder Part vom Geburtstag ein eigener Array eingetrag. Jetzt zieh ich sie mir einzeln. Arrays beginnen immer bei 0, weswegen die erste Position die 0 ist.
                        $birth_day = $explode_birthday[0];
                        $birth_month = $explode_birthday[1];
                        $birth_year = $explode_birthday[2];



                        $birth_year_count = strlen($birth_year);

                        // dann gucken wir mal, ob das Geburtsjahr 4 Ziffern hat, sonst müssen wir auffüllen.
                        if ($birth_year_count < 4) {
                            $zero = "";
                            for ($i = $birth_year_count; $i <= 3; $i++) {
                                $zero = "0";
                            }
                            $birthyear = $zero . $birth_year;
                        } else {
                            $birthyear = $birth_year;
                        }

                        // wir formatieren Geburtstag neu :) und berechnen den Geburtstag daraus.

                        $charabirthday = new DateTime($birth_day . "." . $birth_month . "." . $birthyear);
                        $interval = $inplay->diff($charabirthday);
                        $charaage = $interval->format("%Y Jahre");
                    }
                    eval('$birthdaycharas .= "' . $templates->get('inplaycalendar_birthday') . '";');
                    if ($status != "true") {
                        $status = "true";
                    }
                    $birthday = "ic_birthday";
                }
            }
            // auslesen aus Profilfeld
            elseif ($whichbirthday == 1) {
                $birthdate = sprintf('%02d', $day) . "-" . sprintf('%02d', $month);
                $birthdate2 = sprintf('%02d', $day) . "." . sprintf('%02d', $month);
                $birthdate3 = sprintf('%02d', $month) . "-" . sprintf('%02d', $day);

                if ($birthdayformat == 0) {
                    // Geburtstagsformat dd.mm.yyyy
                    $get_birthday = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "users u
                LEFT JOIN " . TABLE_PREFIX . "userfields uf
                on (u.uid = uf.ufid)
                WHERE {$birthdayfid} like '{$birthdate2}.%'
                ORDER BY username ASC
                ");
                } elseif ($birthdayformat == 1) {
                    // Geburtstagsformat dd-mm-yyyy
                    $get_birthday = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "users u
                LEFT JOIN " . TABLE_PREFIX . "userfields uf
                on (u.uid = uf.ufid)
                WHERE {$birthdayfid} like '{$birthdate}-%'
                ORDER BY username ASC
                ");
                } elseif ($birthdayformat == 2) {

                    // Geburtstagsformat yyyy-mm-dd
                    $get_birthday = $db->query("SELECT *
                FROM " . TABLE_PREFIX . "users u
                LEFT JOIN " . TABLE_PREFIX . "userfields uf
                on (u.uid = uf.ufid)
                WHERE {$birthdayfid} like '%-{$birthdate3}'
                ORDER BY username ASC
                ");
                }


                while ($chara = $db->fetch_array($get_birthday)) {

                    $charaage = 0;
                    $charaname = "";

                    $username = format_name($chara['username'], $chara['usergroup'], $chara['displaygroup']);
                    $charaname = build_profile_link($username, $chara['uid']);

                    if (!empty($chara[$birthdayfid])) {

                        if ($birthdayformat == 0) {
                            // Geburtstagsformat dd.mm.yyyy
                            $explode_birthday = explode(".", $chara[$birthdayfid]);

                            // nun ist jeder Part vom Geburtstag ein eigener Arrayeintrag. Jetzt zieh ich sie mir einzeln. Arrays beginnen immer bei 0, weswegen die erste Position die 0 ist.
                            $birth_day = $explode_birthday[0];
                            $birth_month = $explode_birthday[1];
                            $birth_year = $explode_birthday[2];
                        } elseif ($birthdayformat == 1) {
                            // Geburtstagsformat dd-mm-yyyy
                            $explode_birthday = explode("-", $chara[$birthdayfid]);

                            // nun ist jeder Part vom Geburtstag ein eigener Arrayeintrag. Jetzt zieh ich sie mir einzeln. Arrays beginnen immer bei 0, weswegen die erste Position die 0 ist.
                            $birth_day = $explode_birthday[0];
                            $birth_month = $explode_birthday[1];
                            $birth_year = $explode_birthday[2];
                        } elseif ($birthdayformat == 2) {

                            // Geburtstagsformat yyyy-mm-dd
                            $explode_birthday = explode("-", $chara[$birthdayfid]);

                            // nun ist jeder Part vom Geburtstag ein eigener Arrayeintrag. Jetzt zieh ich sie mir einzeln. Arrays beginnen immer bei 0, weswegen die erste Position die 0 ist.
                            $birth_day = $explode_birthday[2];
                            $birth_month = $explode_birthday[1];
                            $birth_year = $explode_birthday[0];
                        }

                        $birth_year_count = strlen($birth_year);

                        // dann gucken wir mal, ob das Geburtsjahr 4 Ziffern hat, sonst müssen wir auffüllen.
                        if ($birth_year_count < 4) {
                            $zero = "";
                            for ($i = $birth_year_count; $i <= 3; $i++) {
                                $zero = "0";
                            }
                            $birthyear = $zero . $birth_year;
                        } else {
                            $birthyear = $birth_year;
                        }

                        // wir formatieren Geburtstag neu :) und berechnen den Geburtstag daraus.

                        $charabirthday = new DateTime($birth_day . "." . $birth_month . "." . $birthyear);
                        $interval = $inplay->diff($charabirthday);
                        $charaage = $interval->format("%Y Jahre");
                    }
                    eval('$birthdaycharas .= "' . $templates->get('inplaycalendar_birthday') . '";');
                    if ($status != "true") {
                        $status = "true";
                    }
                    $birthday = "ic_birthday";
                }
            }

            // events anzeigen

            $inplaydate = $db->escape_string($inplaydate);

            $get_events = $db->query("
                        SELECT *
                        FROM " . TABLE_PREFIX . "inplayevents
                        WHERE '{$inplaydate}' BETWEEN eventdatestart AND eventdateend
                        and ok != 0
                    ");

            while ($event = $db->fetch_array($get_events)) {
                $eventname = "";
                $eventplace = "";
                $inplayevents = "";

                $eventname = $event['eventname'];
                $eventplace = $lang->sprintf($lang->ic_eventplotplace, $event['eventplace']);

                eval('$inplayevents .= "' . $templates->get('inplaycalendar_events') . '";');

                if ($status != "true") {
                    $status = "true";
                }

                $events = "ic_events";
            }

            $get_plots = $db->query("
                        SELECT *
                        FROM " . TABLE_PREFIX . "inplayplots
                        WHERE '{$inplaydate}' BETWEEN plotdatestart AND plotdateend
                    ");

            while ($plot = $db->fetch_array($get_plots)) {
                $plotname = "";
                $plotplace = "";
                $inplayplots = "";

                $plotname = $plot['plotname'];
                $plotplace = $lang->sprintf($lang->ic_eventplotplace, $plot['plotplace']);

                eval('$inplayplots .= "' . $templates->get('inplaycalendar_plots') . '";');

                if ($status != "true") {
                    $status = "true";
                }

                $plots = "ic_plots";
            }


            // aktuelle Datum
            $today = $daycount . "." . $monthcount . "." . $inplayyear;



            $style = $birthday . " " . $inplayscenes . " " . $plots . " " . $events;

            if ($status == "true") {
                eval('$days .= "' . $templates->get('inplaycalendar_day_popup') . '";');
            } else {
                eval('$days .= "' . $templates->get('inplaycalendar_day') . '";');
            }
        }

        eval('$inplay_month  .= "' . $templates->get('inplaycalendar_month') . '";');
    }



    if ($mybb->settings['ic_show_indexcalendar'] == 0) {
        eval("\$inplaycalendar = \"" . $templates->get("inplaycalendar_global") . "\";");
    } else {
        eval("\$inplaycalendar_index = \"" . $templates->get("inplaycalendar_global") . "\";");
    }

    // für Admins. Neuer Event wurde erstellt

    if ($mybb->usergroup['canmodcp'] == 1) {
        $get_newevents = $db->simple_select("inplayevents", "COUNT(ok) as newevents", "ok = 0");

        $count = $db->fetch_field($get_newevents, "newevents");

        if ($count > 0) {
            $newevents = $lang->sprintf($lang->ic_newalerts, $count);
            eval("\$inplaycalendar_alert = \"" . $templates->get("inplaycalendar_alert") . "\";");
        }
    }
}
// Anzeige über der Kategorie
function inlaycalendar_build_forumbits_forum(&$forum)
{
    global $inplaycalendar_index, $mybb;

    $cat_id = $mybb->settings['ic_indexcalendar'];

    if ($mybb->settings['ic_show_indexcalendar'] == 1) {

        if ($forum['fid'] == $cat_id) {
            $forum['calendar'] = $inplaycalendar_index;
        }
    }
    return $forum;
}

// Play einer neuen Szene zuordnen
function inplaycalendar_newscene()
{
    global $mybb, $forum, $templates, $lang, $thread, $db, $options, $post_errors, $inplaycalendar_plot;
    //Die Sprachdatei
    $lang->load('inplaycalendar');
    $inplay_cat = "";
    $inplay_cat = $mybb->settings['ipt_inplay_id'];
    $plots = array();
    $get_plots = $db->query("SELECT *
    FROM " . TABLE_PREFIX . "inplayplots
    where active = 1
    ORDER BY plotname ASC
    ");

    while ($row = $db->fetch_array($get_plots)) {
        $plots[$row['pid']] = $row['plotname'];
    }

    $forum['parentlist'] = "," . $forum['parentlist'] . ",";
    if (preg_match("/,$inplay_cat,/i", $forum['parentlist'])) {
        if ($mybb->input['previewpost'] || $post_errors) {

            $options = "";

            foreach ($plots as $pid => $plotname) {
                $selected = ($pid == $mybb->input['plot']) ? ' selected="selected"' : '';

                $options .= '<option value="' . $pid . '"' . $selected . '>'
                    . htmlspecialchars_uni($plotname) .
                    '</option>';
            }
        } else {
            $options = "";

            foreach ($plots as $pid => $plotname) {
                $selected = ($pid == $thread['plot']) ? ' selected="selected"' : '';

                $options .= '<option value="' . $pid . '"' . $selected . '>'
                    . htmlspecialchars_uni($plotname) .
                    '</option>';
            }
        }
    }

    eval("\$inplaycalendar_plot = \"" . $templates->get("inplaycalendar_thread") . "\";");
}

// Plot auch mit in der Threadtabelle speichern

function inplaycalendar_newscene_do()
{
    global $db, $mybb, $templates, $tid, $forum;
    // variabeln leeren
    $inplay_cat = "";
    $plotid = 0;

    // variabel füllen
    $inplay_cat = $mybb->settings['ipt_inplay_id'];

    $forum['parentlist'] = "," . $forum['parentlist'] . ",";
    if (preg_match("/,$inplay_cat,/i", $forum['parentlist'])) {


        // und ab in die Datenbank damit :D wir wollen es ja noch auslesen könne
        $plotid = $_POST['plot'];

        $newscene = array(
            "plotid" => $plotid,
        );

        $db->update_query("threads", $newscene, "tid = {$tid}");
    }
}

// Szene editeren
/* Wir möchten die Szene auch editieren */
function inplaycalendar_editscene()
{
    global $mybb, $db, $templates, $forum, $thread, $post_errors, $lang, $inplaycalendar_plot;

    // variabel leeren
    $inplay_cat = "";
    $archive_forum = "";

    // variabel füllen
    $inplay_cat = $mybb->settings['ipt_inplay_id'];
    $archive_forum = $mybb->setting['ipt_archive_id'];

    $plots = array();

    $get_plots = $db->query("SELECT *
    FROM " . TABLE_PREFIX . "inplayplots
    where active = 1
    ORDER BY plotname ASC
    ");

    while ($row = $db->fetch_array($get_plots)) {
        $plots[$row['pid']] = $row['plotname'];
    }

    // und einmal auslesen
    $query = $db->simple_select(
        "threads",
        "plotid",
        "tid=" . (int)$thread['tid']
    );


    $thread_plot = (int)$db->fetch_field($query, "plotid");

    $selected_plot = ($mybb->input['previewpost'] || $post_errors)
        ? $mybb->get_input('plot', MyBB::INPUT_INT)
        : $thread_plot;

    $forum['parentlist'] = "," . $forum['parentlist'] . ",";

    if (preg_match("/,$inplay_cat,/i", $forum['parentlist']) || preg_match("/,$archive_forum,/i", $forum['parentlist'])) {
        $pid = $mybb->get_input('pid', MyBB::INPUT_INT);

        if ($thread['firstpost'] == $pid) {
            $options = '';

            foreach ($plots as $plotid => $plotname) {
                $selected = ($plotid == $selected_plot) ? ' selected="selected"' : '';

                $options .= '<option value="' . $plotid . '"' . $selected . '>'
                    . htmlspecialchars_uni($plotname) .
                    '</option>';
            }
        }
    }

    eval("\$inplaycalendar_plot = \"" . $templates->get("inplaycalendar_thread") . "\";");
}


/* geänderte Daten  in die Datenbank überspielen*/
function inplaycalendar_editscene_do()
{
    global $mybb, $forum, $db, $templates, $thread, $tid, $pid;
    // variabel leeren
    $inplay_cat = "";
    $archive_forum = "";

    // variabel füllen
    $inplay_cat = $mybb->setting['ipt_inplay_id'];
    $archive_forum = $mybb->setting['ipt_archive_id'];

    $forum['parentlist'] = "," . $forum['parentlist'] . ",";
    if (preg_match("/,$inplay_cat,/i", $forum['parentlist']) or preg_match("/$archive_forum,/i", $forum['parentlist'])) {
        if ($thread['firstpost'] == $pid) {
            $plotid = $mybb->input['plot'];

            $editscene = array(
                "plotid" => $plotid
            );

            $db->update_query("threads", $editscene, "tid = {$tid}");
        }
    }
}


// modcp
function inlaycalendar_modcp_nav()
{
    global $modcp_nav_inplaycalendar, $templates, $lang;
    $lang->load('inplaycalendar');
    eval("\$modcp_nav_inplaycalendar = \"" . $templates->get("inplaycalendar_modcp_nav") . "\";");
}

function inplaycalendar_modcp()
{
    global $mybb, $templates, $lang, $header, $headerinclude, $footer, $db, $page, $modcp_nav, $parser, $pmhandler,  $session;
    require_once MYBB_ROOT . "inc/class_parser.php";
    $parser = new postParser;
    require_once MYBB_ROOT . "inc/datahandlers/pm.php";
    $pmhandler = new PMDataHandler();

    $options = array(
        "allow_html" => 1,
        "allow_mycode" => 1,
        "allow_smilies" => 1,
        "allow_imgcode" => 1,
        "filter_badwords" => 0,
        "nl2br" => 1,
        "allow_videocode" => 0
    );

    $lang->load('inplaycalendar');
    if ($mybb->get_input('action') == 'events') {
        add_breadcrumb($lang->ic_modcp_events, "modcp.php?action=events");

        // ziehe alle offenen Events
        $query = $db->query("SELECT *
            FROM " . TABLE_PREFIX . "inplayevents
            where ok = 0
            ");

        while ($row = $db->fetch_array($query)) {
            $eventname = "";
            $eventdate = "";
            $eventdesc = "";
            $eventstart = "";
            $eventend = "";
            $eventgroup = "";
            $eventplace = "";
            $eventtitle = "";
            $eid = 0;

            $eventstart = date("d.m.Y", strtotime($row['eventdatestart']));
            $eventend = date("d.m.Y", strtotime($row['eventdateend']));
            $eid = $row['eid'];
            $eventname = $row['eventname'];
            $eventdate = $lang->sprintf($lang->ic_eventdate, $eventstart, $eventend);
            $eventgroup = $lang->sprintf($lang->ic_eventshowgroup, $row['eventgroup']);
            $eventplace = $lang->sprintf($lang->ic_eventshowplace, $row['eventplace']);
            $eventdesc = html_entity_decode($parser->parse_message($row['eventdesc'], $options));
            eval("\$openevents .= \"" . $templates->get("inplaycalendar_modcp_events") . "\";");
        }

        if (isset($_POST['acceptevent'])) {
            $eid = 0;
            $eventname = "";
            $uid = 0;
            $eid = $_POST['eid'];

            $get_event = $db->fetch_array($db->simple_select("inplayevents", "*", "eid = {$eid}"));
            $eventname = $db->escape_string($get_event['eventname']);
            $uid = $get_event['uid'];

            if (class_exists('MybbStuff_MyAlerts_AlertTypeManager')) {
                $alertType = MybbStuff_MyAlerts_AlertTypeManager::getInstance()->getByCode('myalerts_inplaycalendar_accept');
                if ($alertType != NULL && $alertType->getEnabled() && $mybb->user['uid'] != $uid) {
                    $alert = new MybbStuff_MyAlerts_Entity_Alert((int) $uid, $alertType);
                    $alert->setExtraDetails([
                        'eventname' => $eventname,
                    ]);
                    MybbStuff_MyAlerts_AlertManager::getInstance()->addAlert($alert);
                }
            }
            $getok = array(
                "ok" => "1",
            );

            $db->update_query("inplayevents", $getok, "eid ='" . $eid . "'");
            redirect("modcp.php?action=events", $lang->ic_accept_event_solved);
        }

        if (isset($_POST['denyevent'])) {
            $eid = 0;
            $eventname = "";
            $uid = 0;
            $reason = "";
            $eventdesc = "";

            $eid = $_POST['eid'];
            $get_event = $db->fetch_array($db->simple_select("inplayevents", "*", "eid = {$eid}"));
            $eventname = $db->escape_string($get_event['eventname']);
            $uid = $get_event['uid'];
            $reason = $db->escape_string($_POST['reason']);
            $eventname = $get_event['eventname'];
            $eventdesc = html_entity_decode($parser->parse_message($get_event['eventdesc'], $options));
            $message = $lang->sprintf($lang->ic_deny_text, $eventname, $reason, $eventdesc);
            $fromuid = $mybb->user['uid'];
            $can_pm = $db->fetch_field($db->simple_select("users", "receivepms", "uid = '{$uid}'"), "receivepms");
            if ($can_pm == 1) {

                $pm = array(
                    "subject" => "{$lang->ic_deny_event}",
                    "message" => $message,
                    //to: wer muss die anfrage bestätigen
                    "fromid" => $fromuid,
                    //from: wer hat die anfrage gestellt
                    "toid" => $uid
                );

                $pm['options'] = array(
                    'signature' => '0',
                    'savecopy' => '0',
                    'disablesmilies' => '0',
                    'readreceipt' => '0',
                );
                if (isset($session)) {
                    $pm['ipaddress'] = $session->packedip;
                }
                // $pmhandler->admin_override = true;
                $pmhandler->set_data($pm);
                if (!$pmhandler->validate_pm())
                    return false;
                else {
                    $pmhandler->insert_pm();
                }
            }

            $db->delete_query("inplayevents", "eid = '{$eid}'");
            redirect("modcp.php?action=events", "{$lang->ic_deny_event_solved}");
        }

        eval("\$page = \"" . $templates->get("inplaycalendar_modcp") . "\";");
        output_page($page);
    }
}

// Admin CP konfigurieren - 
//Action Handler erstellen

function inplaycalendar_admin_config_action_handler(&$actions)
{
    $actions['inplaycalendar'] = array(
        'active' => 'inplaycalendar',
        'file' => 'inplaycalendar'
    );

    $actions['inplaycalendarevent'] = array(
        'active' => 'inplaycalendarevent',
        'file' => 'inplaycalendar'
    );

    $actions['inplaycalendarplot'] = array(
        'active' => 'inplaycalendarplot',
        'file' => 'inplaycalendar'
    );
}

// ACP Permissions - Berechtigungen für Admins
function inplaycalendar_admin_config_permissions(&$admin_permissions)
{
    global $lang;

    $lang->load('inplaycalendar');

    $admin_permissions['inplaycalendarevent'] = $lang->inplaycalendarevent_canadmin;
    $admin_permissions['inplaycalendarplot'] = $lang->inplaycalendarplot_canadmin;

    return $admin_permissions;
}


// ACP Menü
function inplaycalendar_admin_config_menu(&$sub_menu)
{
    global $lang;

    $lang->load('inplaycalendar');


    $sub_menu['inplaycalendarevent'] = array(
        'title' => $lang->inplaycalendar_nav_events,
        'link' => 'index.php?module=config-inplaycalendar&action=inplaycalendarevent'
    );


    $sub_menu['inplaycalendarplot'] = array(
        'title' => $lang->inplaycalendar_nav_plots,
        'link' => 'index.php?module=config-inplaycalendar&action=inplaycalendarplot'
    );


    return $sub_menu;
}

function inplaycalendar_manage_inplaycalendar()
{
    global $mybb, $db, $lang, $page, $run_module, $action_file;
    $lang->load('inplaycalendar');

    // Plots
    if ($run_module == 'config' && $action_file == "inplaycalendar") {
        // Event Übersicht
        if ($mybb->input['action'] == "inplaycalendarevent") {

            // Add a breadcrumb - Navigation Seite
            $page->add_breadcrumb_item($lang->inplaycalendar_overviewevent);

            $page->output_header($lang->inplaycalendar . " - " . $lang->inplaycalendar_overviewevent);


            //Übersichtsseite über aller Plots
            $sub_tabs['inplaycalendarevent'] = [
                "title" => $lang->inplaycalendar_overviewevent,
                "link" => "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent",
                "description" => $lang->inplaycalendar_overviewevent_desc
            ];

            //Neuen Plot hinzufügen
            $sub_tabs['inplaycalendar_addevent'] = [
                "title" => $lang->inplaycalendar_addevent,
                "link" => "index.php?module=config-inplaycalendar&amp;action=add_event",
                "description" => $lang->inplaycalendar_addevent_desc
            ];


            $page->output_nav_tabs($sub_tabs, 'inplaycalendarevent');


            //Übersichtsseite erstellen
            $form = new Form(
                "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent",
                "post"
            );


            //Hauptcontainer!
            $form_container = new FormContainer("<div style=\"text-align: center;\">$lang->inplaycalendar</div>");

            // die Unteren spalten
            $form_container->output_row_header("<div style=\"text-align: center;\">$lang->inplaycalendar_title</div>");
            $form_container->output_row_header("<div style=\"text-align: center;\">$lang->inplaycalendar_desc</div>");
            $form_container->output_row_header("<div style=\"text-align: center;\">$lang->inplaycalendar_date</div>");
            $form_container->output_row_header("<div style=\"text-align: center;\">$lang->inplaycalendar_status_event</div>");

            //Optionen
            $form_container->output_row_header(
                $lang->inplaycalendar_option,
                array('style' => 'text-align: center; width: 10%;')
            );


            // Plots auslesen
            $get_events = $db->query("
            SELECT *
            FROM " . TABLE_PREFIX . "inplayevents
            ORDER BY eventdatestart ASC
        ");


            while ($event = $db->fetch_array($get_events)) {

                $start = DateTime::createFromFormat('Y-m-d', $event['eventdatestart']);
                $end = DateTime::createFromFormat('Y-m-d', $event['eventdateend']);

                $eventstartdate = $start ? $start->format('d.m.Y') : '-';
                $eventendtdate = $end ? $end->format('d.m.Y') : '-';


                $form_container->output_cell(
                    '<strong>' . htmlspecialchars_uni($event['eventname']) . '</strong>
                <br />
                <div style="font-size: 10px; padding-top: 10px;">
                <strong>' . $lang->inplaycalendar_overvieweventgroup . '</strong> 
                ' . htmlspecialchars_uni($event['eventgroup']) . '
                </div>',
                    array(
                        "class" => "align_center",
                        'style' => 'width: 20%;'
                    )
                );


                $form_container->output_cell(
                    "<div style='max-height:100px; overflow:auto; text-align:justify; padding:0 5px;'>"
                        . htmlspecialchars_uni($event['eventdesc']) .
                        "</div>",
                    array(
                        'style' => 'width:35%;'
                    )
                );


                $form_container->output_cell(
                    $eventstartdate . ' bis ' . $eventendtdate,
                    array(
                        "class" => "align_center",
                        'style' => 'width:20%;'
                    )
                );


                if ($event['ok'] == "0") {
                    $event_status = "<img src='styles/default/images/icons/no_change.png' title='{$lang->event_noaccept}'>";
                } else {
                    $event_status = "<img src='styles/default/images/icons/success.png' title='{$lang->event_accept}'>";
                }


                $form_container->output_cell(
                    '<div style="text-align:center;">' . $event_status . '</div>',
                    array(
                        "class" => "align_center",
                        'style' => 'width:5%;'
                    )
                );


                $popup = new PopupMenu(
                    "event_{$event['eid']}",
                    $lang->inplaycalendar_eventoptionen
                );


                $popup->add_item(
                    $lang->inplaycalendar_eventedit,
                    "index.php?module=config-inplaycalendar&amp;action=edit_event&amp;eid={$event['eid']}"
                );


                $popup->add_item(
                    $lang->inplaycalendar_eventdelete,
                    "index.php?module=config-inplaycalendar&amp;action=delete_event&amp;eid={$event['eid']}"
                        . "&amp;my_post_key={$mybb->post_code}"
                );


                $form_container->output_cell(
                    $popup->fetch(),
                    array("class" => "align_center")
                );


                $form_container->construct_row();
            }


            $form_container->end();
            $form->end();

            $page->output_footer();
            exit;
        }

        $error = [];

        if ($mybb->input['action'] == "add_event") {

            if ($mybb->request_method == "post") {

                $eventname      = $db->escape_string($mybb->get_input('eventname'));
                $eventdesc      = $db->escape_string($mybb->get_input('eventdesc'));
                $eventplace     = $db->escape_string($mybb->get_input('eventplace'));
                $eventstartdate = $db->escape_string($mybb->get_input('eventdatestart'));
                $eventendtdate  = $db->escape_string($mybb->get_input('eventdateend'));
                $eventgroup     = $db->escape_string($mybb->get_input('eventgroup'));


                if ($eventname === '') {
                    $error[] = $lang->inplaycalendar_error_eventtitle;
                }

                if ($eventdesc === '') {
                    $error[] = $lang->inplaycalendar_error_eventdesc;
                }

                if ($eventplace === '') {
                    $error[] = $lang->inplaycalendar_error_eventplace;
                }


                // Datumsformat prüfen (YYYY-MM-DD)
                $start = DateTime::createFromFormat('Y-m-d', $eventstartdate);

                if (!$start || $start->format('Y-m-d') !== $eventstartdate) {
                    $error[] = $lang->inplaycalendar_error_eventstartdate;
                }


                $end = DateTime::createFromFormat('Y-m-d', $eventendtdate);

                if (!$end || $end->format('Y-m-d') !== $eventendtdate) {
                    $error[] = $lang->inplaycalendar_error_eventenddate;
                }


                if (empty($error)) {

                    $new_event = [
                        "eventname"      => $eventname,
                        "eventdesc"      => $eventdesc,
                        "eventplace"     => $eventplace,
                        "eventdatestart" => $eventstartdate,
                        "eventdateend"   => $eventendtdate,
                        "eventgroup"     => $eventgroup,
                        "ok"             => 1,
                        "uid"            => (int)$mybb->user['uid']
                    ];


                    $db->insert_query("inplayevents", $new_event);


                    $mybb->input['module'] = "inplaycalendar";
                    $mybb->input['action'] = $lang->inplaycalendar_eventadd_solved;

                    log_admin_action(htmlspecialchars_uni($eventname));


                    flash_message($lang->inplaycalendar_eventadd_solved, 'success');

                    admin_redirect(
                        "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent"
                    );
                }
            }


            // ACP Aufbau
            $page->add_breadcrumb_item($lang->inplaycalendar_addevent);

            $page->output_header(
                $lang->inplaycalendar . " - " . $lang->inplaycalendar_addevent
            );


            //Übersichtsseite über aller Plots
            $sub_tabs['inplaycalendarevent'] = [
                "title" => $lang->inplaycalendar_overviewevent,
                "link" => "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent",
                "description" => $lang->inplaycalendar_overviewevent_desc
            ];


            //Neuen Plot hinzufügen
            $sub_tabs['inplaycalendar_addevent'] = [
                "title" => $lang->inplaycalendar_addevent,
                "link" => "index.php?module=config-inplaycalendar&amp;action=add_event",
                "description" => $lang->inplaycalendar_addevent_desc
            ];


            $page->output_nav_tabs($sub_tabs, 'inplaycalendar_addevent');


            // Formular
            $form = new Form(
                "index.php?module=config-inplaycalendar&amp;action=add_event",
                "post",
                "",
                1
            );


            $form_container = new FormContainer(
                $lang->inplaycalendar_addevent
            );


            if (!empty($error)) {
                $page->output_inline_error($error);
            }


            $form_container->output_row(
                $lang->inplaycalendar_eventname . "<em>*</em>",
                $lang->inplaycalendar_eventname_desc,
                $form->generate_text_box(
                    'eventname',
                    $mybb->get_input('eventname')
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventplace . "<em>*</em>",
                $lang->inplaycalendar_eventplace_desc,
                $form->generate_text_box(
                    'eventplace',
                    $mybb->get_input('eventplace')
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventstartdate . "<em>*</em>",
                $lang->inplaycalendar_eventstartdate_desc,
                '<input type="text" class="text_input" name="eventdatestart" value="' .
                    htmlspecialchars_uni($mybb->get_input('eventdatestart')) .
                    '" placeholder="YYYY-MM-DD" />'
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventenddate . "<em>*</em>",
                $lang->inplaycalendar_eventenddate_desc,
                '<input type="text" class="text_input" name="eventdateend" value="' .
                    htmlspecialchars_uni($mybb->get_input('eventdateend')) .
                    '" placeholder="YYYY-MM-DD" />'
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventdesc . "<em>*</em>",
                $lang->inplaycalendar_eventdesc_desc,
                $form->generate_text_area(
                    'eventdesc',
                    $mybb->get_input('eventdesc')
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventgroup,
                $lang->inplaycalendar_eventgroup_group,
                $form->generate_text_box(
                    'eventgroup',
                    $mybb->get_input('eventgroup')
                )
            );


            $form_container->end();


            $buttons[] = $form->generate_submit_button(
                $lang->inplaycalendar_addevent_send
            );


            $form->output_submit_wrapper($buttons);

            $form->end();

            $page->output_footer();

            exit;
        }

        // event bearbeiten
        if ($mybb->input['action'] == "edit_event") {

            $error = [];

            if ($mybb->request_method == "post") {

                $eid = $mybb->get_input('eid', MyBB::INPUT_INT);

                $eventname      = $db->escape_string($mybb->get_input('eventname'));
                $eventdesc      = $db->escape_string($mybb->get_input('eventdesc'));
                $eventplace     = $db->escape_string($mybb->get_input('eventplace'));
                $eventstartdate = $db->escape_string($mybb->get_input('eventdatestart'));
                $eventendtdate  = $db->escape_string($mybb->get_input('eventdateend'));
                $eventgroup     = $db->escape_string($mybb->get_input('eventgroup'));


                if ($eventname === '') {
                    $error[] = $lang->inplaycalendar_error_eventtitle;
                }

                if ($eventdesc === '') {
                    $error[] = $lang->inplaycalendar_error_eventdesc;
                }

                if ($eventplace === '') {
                    $error[] = $lang->inplaycalendar_error_eventplace;
                }


                // Datumsformat prüfen (YYYY-MM-DD)
                $start = DateTime::createFromFormat('Y-m-d', $eventstartdate);

                if (!$start || $start->format('Y-m-d') !== $eventstartdate) {
                    $error[] = $lang->inplaycalendar_error_eventstartdate;
                }


                $end = DateTime::createFromFormat('Y-m-d', $eventendtdate);

                if (!$end || $end->format('Y-m-d') !== $eventendtdate) {
                    $error[] = $lang->inplaycalendar_error_eventenddate;
                }


                if (empty($error)) {

                    $edit_event = [
                        "eventname"      => $eventname,
                        "eventdesc"      => $eventdesc,
                        "eventplace"     => $eventplace,
                        "eventdatestart" => $eventstartdate,
                        "eventdateend"   => $eventendtdate,
                        "eventgroup"     => $eventgroup,
                        "ok"             => 1,
                        "uid"            => (int)$mybb->user['uid']
                    ];


                    $db->update_query(
                        "inplayevents",
                        $edit_event,
                        "eid = '{$eid}'"
                    );


                    $mybb->input['module'] = "inplaycalendar";
                    $mybb->input['action'] = $lang->inplaycalendar_eventedit_solved;

                    log_admin_action(htmlspecialchars_uni($eventname));


                    flash_message(
                        $lang->inplaycalendar_eventedit_solved,
                        'success'
                    );


                    admin_redirect(
                        "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent"
                    );
                }
            }


            // ACP Aufbau
            $page->add_breadcrumb_item($lang->inplaycalendar_editevent);


            $page->output_header(
                $lang->inplaycalendar . " - " . $lang->inplaycalendar_overviewevent
            );


            //Übersichtsseite über aller Plots
            $sub_tabs['inplaycalendarevent'] = [
                "title" => $lang->inplaycalendar_overviewevent,
                "link" => "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent",
                "description" => $lang->inplaycalendar_overviewevent_desc
            ];


            // Plot bearbeiten
            $sub_tabs['inplaycalendar_editevent'] = [
                "title" => $lang->inplaycalendar_editevent,
                "link" => "index.php?module=config-inplaycalendar&amp;action=edit_event",
                "description" => $lang->inplaycalendar_editevent_desc
            ];


            $page->output_nav_tabs(
                $sub_tabs,
                'inplaycalendar_editevent'
            );


            // Daten laden
            $eid = $mybb->get_input('eid', MyBB::INPUT_INT);

            $query = $db->simple_select(
                "inplayevents",
                "*",
                "eid={$eid}"
            );

            $edit_event = $db->fetch_array($query);


            if (!empty($error)) {
                $page->output_inline_error($error);
            }


            // Formular
            $form = new Form(
                "index.php?module=config-inplaycalendar&amp;action=edit_event",
                "post",
                "",
                1
            );


            echo $form->generate_hidden_field(
                'eid',
                $eid
            );


            $form_container = new FormContainer(
                $lang->inplaycalendar_editevent
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventname . "<em>*</em>",
                $lang->inplaycalendar_eventname_desc,
                $form->generate_text_box(
                    'eventname',
                    $edit_event['eventname']
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventplace . "<em>*</em>",
                $lang->inplaycalendar_eventplace_desc,
                $form->generate_text_box(
                    'eventplace',
                    $edit_event['eventplace']
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventstartdate . "<em>*</em>",
                $lang->inplaycalendar_eventstartdate_desc,
                '<input type="text" class="text_input" name="eventdatestart" value="' .
                    htmlspecialchars_uni($edit_event['eventdatestart']) .
                    '" placeholder="YYYY-MM-DD" />'
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventenddate . "<em>*</em>",
                $lang->inplaycalendar_eventenddate_desc,
                '<input type="text" class="text_input" name="eventdateend" value="' .
                    htmlspecialchars_uni($edit_event['eventdateend']) .
                    '" placeholder="YYYY-MM-DD" />'
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventdesc . "<em>*</em>",
                $lang->inplaycalendar_eventdesc_desc,
                $form->generate_text_area(
                    'eventdesc',
                    $edit_event['eventdesc']
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_eventgroup,
                $lang->inplaycalendar_eventgroup_group,
                $form->generate_text_box(
                    'eventgroup',
                    $edit_event['eventgroup']
                )
            );


            $form_container->end();


            $buttons[] = $form->generate_submit_button(
                $lang->inplaycalendar_editevent
            );


            $form->output_submit_wrapper($buttons);

            $form->end();

            $page->output_footer();

            exit;
        }
        if ($mybb->input['action'] == "delete_event") {

            $eid = $mybb->get_input('eid', MyBB::INPUT_INT);

            $query = $db->simple_select(
                "inplayevents",
                "*",
                "eid={$eid}"
            );

            $delete_event = $db->fetch_array($query);


            if (empty($eid)) {

                flash_message(
                    $lang->inplaycalendar_error_option,
                    'error'
                );

                admin_redirect(
                    "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent"
                );
            }


            // Cancel button pressed?
            if (isset($mybb->input['no']) && $mybb->input['no']) {

                admin_redirect(
                    "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent"
                );
            }


            if (!verify_post_check($mybb->input['my_post_key'])) {

                flash_message(
                    $lang->invalid_post_verify_key2,
                    'error'
                );

                admin_redirect(
                    "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent"
                );
            } else {


                if ($mybb->request_method == "post") {


                    $db->delete_query(
                        "inplayevents",
                        "eid={$eid}"
                    );


                    $mybb->input['module'] = "inplaycalendar";
                    $mybb->input['action'] = $lang->inplaycalendar_accept_event_solved;


                    log_admin_action(
                        htmlspecialchars_uni($delete_event['eventname'])
                    );


                    flash_message(
                        $lang->inplaycalendar_accept_event_solved,
                        'success'
                    );


                    admin_redirect(
                        "index.php?module=config-inplaycalendar&amp;action=inplaycalendarevent"
                    );
                } else {


                    $page->output_confirm_action(
                        "index.php?module=config-inplaycalendar&amp;action=delete_event&amp;eid={$eid}",
                        $lang->inplaycalendar_event_delete_question
                    );
                }
            }
        }

        // Plot Übersicht
        if ($mybb->input['action'] == "inplaycalendarplot") {

            // Add a breadcrumb - Navigation Seite
            $page->add_breadcrumb_item($lang->inplaycalendar_overviewplot);

            $page->output_header($lang->inplaycalendar . " - " . $lang->inplaycalendar_overviewplot);


            //Übersichtsseite über aller Plots
            $sub_tabs['inplaycalendarplot'] = [
                "title" => $lang->inplaycalendar_overviewplot,
                "link" => "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot",
                "description" => $lang->inplaycalendar_overviewplot_desc
            ];

            //Neuen Plot hinzufügen
            $sub_tabs['inplaycalendar_addplot'] = [
                "title" => $lang->inplaycalendar_addplot,
                "link" => "index.php?module=config-inplaycalendar&amp;action=add_plot",
                "description" => $lang->inplaycalendar_addplot_desc
            ];


            $page->output_nav_tabs($sub_tabs, 'inplaycalendarplot');


            //Übersichtsseite erstellen
            $form = new Form(
                "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot",
                "post"
            );


            //Hauptcontainer!
            $form_container = new FormContainer("<div style=\"text-align: center;\">$lang->inplaycalendar</div>");

            // die Unteren spalten
            $form_container->output_row_header("<div style=\"text-align: center;\">$lang->inplaycalendar_title</div>");
            $form_container->output_row_header("<div style=\"text-align: center;\">$lang->inplaycalendar_desc</div>");
            $form_container->output_row_header("<div style=\"text-align: center;\">$lang->inplaycalendar_date</div>");
            $form_container->output_row_header("<div style=\"text-align: center;\">$lang->inplaycalendar_status</div>");

            //Optionen
            $form_container->output_row_header(
                $lang->inplaycalendar_option,
                array('style' => 'text-align: center; width: 10%;')
            );


            // Plots auslesen
            $get_plots = $db->query("
            SELECT *
            FROM " . TABLE_PREFIX . "inplayplots
            ORDER BY plotdatestart ASC
        ");


            while ($plot = $db->fetch_array($get_plots)) {

                $start = DateTime::createFromFormat('Y-m-d', $plot['plotdatestart']);
                $end = DateTime::createFromFormat('Y-m-d', $plot['plotdateend']);

                $plotstartdate = $start ? $start->format('d.m.Y') : '-';
                $plotendtdate = $end ? $end->format('d.m.Y') : '-';


                $form_container->output_cell(
                    '<strong>' . htmlspecialchars_uni($plot['plotname']) . '</strong>
                <br />
                <div style="font-size: 10px; padding-top: 10px;">
                <strong>' . $lang->inplaycalendar_overviewplotgroup . '</strong> 
                ' . htmlspecialchars_uni($plot['plotgroup']) . '
                </div>',
                    array(
                        "class" => "align_center",
                        'style' => 'width: 20%;'
                    )
                );


                $form_container->output_cell(
                    "<div style='max-height:100px; overflow:auto; text-align:justify; padding:0 5px;'>"
                        . htmlspecialchars_uni($plot['plotdesc']) .
                        "</div>",
                    array(
                        'style' => 'width:35%;'
                    )
                );


                $form_container->output_cell(
                    $plotstartdate . ' bis ' . $plotendtdate,
                    array(
                        "class" => "align_center",
                        'style' => 'width:20%;'
                    )
                );


                if ($plot['active'] == "0") {
                    $plot_status = "<img src='styles/default/images/icons/no_change.png' title='{$lang->plot_noactive}'>";
                } else {
                    $plot_status = "<img src='styles/default/images/icons/success.png' title='{$lang->plot_active}'>";
                }


                $form_container->output_cell(
                    '<div style="text-align:center;">' . $plot_status . '</div>',
                    array(
                        "class" => "align_center",
                        'style' => 'width:5%;'
                    )
                );


                $popup = new PopupMenu(
                    "plot_{$plot['pid']}",
                    $lang->inplaycalendar_plotoptionen
                );


                $popup->add_item(
                    $lang->inplaycalendar_plotedit,
                    "index.php?module=config-inplaycalendar&amp;action=edit_plot&amp;pid={$plot['pid']}"
                );


                $popup->add_item(
                    $lang->inplaycalendar_plotdelete,
                    "index.php?module=config-inplaycalendar&amp;action=delete_plot&amp;pid={$plot['pid']}"
                        . "&amp;my_post_key={$mybb->post_code}"
                );


                $form_container->output_cell(
                    $popup->fetch(),
                    array("class" => "align_center")
                );


                $form_container->construct_row();
            }


            $form_container->end();
            $form->end();

            $page->output_footer();
            exit;
        }

        $error = [];

        if ($mybb->input['action'] == "add_plot") {

            if ($mybb->request_method == "post") {

                $plotname      = $db->escape_string($mybb->get_input('plotname'));
                $plotdesc      = $db->escape_string($mybb->get_input('plotdesc'));
                $plotplace     = $db->escape_string($mybb->get_input('plotplace'));
                $plotstartdate = $db->escape_string($mybb->get_input('plotdatestart'));
                $plotendtdate  = $db->escape_string($mybb->get_input('plotdateend'));
                $plotgroup     = $db->escape_string($mybb->get_input('plotgroup'));
                $active     = $db->escape_string($mybb->get_input('active'));

                if ($plotname === '') {
                    $error[] = $lang->inplaycalendar_error_plottitle;
                }

                if ($plotdesc === '') {
                    $error[] = $lang->inplaycalendar_error_plotdesc;
                }

                if ($plotplace === '') {
                    $error[] = $lang->inplaycalendar_error_plotplace;
                }


                // Datumsformat prüfen (YYYY-MM-DD)
                $start = DateTime::createFromFormat('Y-m-d', $plotstartdate);

                if (!$start || $start->format('Y-m-d') !== $plotstartdate) {
                    $error[] = $lang->inplaycalendar_error_plotstartdate;
                }


                $end = DateTime::createFromFormat('Y-m-d', $plotendtdate);

                if (!$end || $end->format('Y-m-d') !== $plotendtdate) {
                    $error[] = $lang->inplaycalendar_error_plotenddate;
                }


                if (empty($error)) {

                    $new_plot = [
                        "plotname"      => $plotname,
                        "plotdesc"      => $plotdesc,
                        "plotplace"     => $plotplace,
                        "plotdatestart" => $plotstartdate,
                        "plotdateend"   => $plotendtdate,
                        "plotgroup"     => $plotgroup,
                        "active"        => $active
                    ];


                    $db->insert_query("inplayplots", $new_plot);


                    $mybb->input['module'] = "inplaycalendar";
                    $mybb->input['action'] = $lang->inplaycalendar_plotadd_solved;

                    log_admin_action(htmlspecialchars_uni($plotname));


                    flash_message($lang->inplaycalendar_plotadd_solved, 'success');

                    admin_redirect(
                        "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot"
                    );
                }
            }


            // ACP Aufbau
            $page->add_breadcrumb_item($lang->inplaycalendar_addplot);

            $page->output_header(
                $lang->inplaycalendar . " - " . $lang->inplaycalendar_addplot
            );


            //Übersichtsseite über aller Plots
            $sub_tabs['inplaycalendarplot'] = [
                "title" => $lang->inplaycalendar_overviewplot,
                "link" => "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot",
                "description" => $lang->inplaycalendar_overviewplot_desc
            ];


            //Neuen Plot hinzufügen
            $sub_tabs['inplaycalendar_addplot'] = [
                "title" => $lang->inplaycalendar_addplot,
                "link" => "index.php?module=config-inplaycalendar&amp;action=add_plot",
                "description" => $lang->inplaycalendar_addplot_desc
            ];


            $page->output_nav_tabs($sub_tabs, 'inplaycalendar_addplot');


            // Formular
            $form = new Form(
                "index.php?module=config-inplaycalendar&amp;action=add_plot",
                "post",
                "",
                1
            );


            $form_container = new FormContainer(
                $lang->inplaycalendar_addplot
            );


            if (!empty($error)) {
                $page->output_inline_error($error);
            }


            $form_container->output_row(
                $lang->inplaycalendar_plotname . "<em>*</em>",
                $lang->inplaycalendar_plotname_desc,
                $form->generate_text_box(
                    'plotname',
                    $mybb->get_input('plotname')
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotplace . "<em>*</em>",
                $lang->inplaycalendar_plotplace_desc,
                $form->generate_text_box(
                    'plotplace',
                    $mybb->get_input('plotplace')
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotstartdate . "<em>*</em>",
                $lang->inplaycalendar_plotstartdate_desc,
                '<input type="text" class="text_input" name="plotdatestart" value="' .
                    htmlspecialchars_uni($mybb->get_input('plotdatestart')) .
                    '" placeholder="YYYY-MM-DD" />'
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotenddate . "<em>*</em>",
                $lang->inplaycalendar_plotenddate_desc,
                '<input type="text" class="text_input" name="plotdateend" value="' .
                    htmlspecialchars_uni($mybb->get_input('plotdateend')) .
                    '" placeholder="YYYY-MM-DD" />'
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotdesc . "<em>*</em>",
                $lang->inplaycalendar_plotdesc_desc,
                $form->generate_text_area(
                    'plotdesc',
                    $mybb->get_input('plotdesc')
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotgroup,
                $lang->inplaycalendar_plotgroup_desc,
                $form->generate_text_box(
                    'plotgroup',
                    $mybb->get_input('plotgroup')
                )
            );


            $active = $mybb->request_method == "post"
                ? $mybb->get_input('active', MyBB::INPUT_INT)
                : 1;

            $form_container->output_row(
                $lang->inplaycalendar_plotactive,
                $lang->inplaycalendar_plotactive_desc,
                $form->generate_yes_no_radio('active', $active)
            );

            $form_container->end();


            $buttons[] = $form->generate_submit_button(
                $lang->inplaycalendar_addplot_send
            );


            $form->output_submit_wrapper($buttons);

            $form->end();

            $page->output_footer();

            exit;
        }

        // plot bearbeiten
        if ($mybb->input['action'] == "edit_plot") {

            $error = [];

            if ($mybb->request_method == "post") {

                $pid = $mybb->get_input('pid', MyBB::INPUT_INT);

                $plotname      = $db->escape_string($mybb->get_input('plotname'));
                $plotdesc      = $db->escape_string($mybb->get_input('plotdesc'));
                $plotplace     = $db->escape_string($mybb->get_input('plotplace'));
                $plotstartdate = $db->escape_string($mybb->get_input('plotdatestart'));
                $plotendtdate  = $db->escape_string($mybb->get_input('plotdateend'));
                $plotgroup     = $db->escape_string($mybb->get_input('plotgroup'));
                $active     = $db->escape_string($mybb->get_input('active'));

                if ($plotname === '') {
                    $error[] = $lang->inplaycalendar_error_plottitle;
                }

                if ($plotdesc === '') {
                    $error[] = $lang->inplaycalendar_error_plotdesc;
                }

                if ($plotplace === '') {
                    $error[] = $lang->inplaycalendar_error_plotplace;
                }


                // Datumsformat prüfen (YYYY-MM-DD)
                $start = DateTime::createFromFormat('Y-m-d', $plotstartdate);

                if (!$start || $start->format('Y-m-d') !== $plotstartdate) {
                    $error[] = $lang->inplaycalendar_error_plotstartdate;
                }


                $end = DateTime::createFromFormat('Y-m-d', $plotendtdate);

                if (!$end || $end->format('Y-m-d') !== $plotendtdate) {
                    $error[] = $lang->inplaycalendar_error_plotenddate;
                }


                if (empty($error)) {

                    $edit_plot = [
                        "plotname"      => $plotname,
                        "plotdesc"      => $plotdesc,
                        "plotplace"     => $plotplace,
                        "plotdatestart" => $plotstartdate,
                        "plotdateend"   => $plotendtdate,
                        "plotgroup"     => $plotgroup,
                        "active"        => $active
                    ];


                    $db->update_query(
                        "inplayplots",
                        $edit_plot,
                        "pid = '{$pid}'"
                    );


                    $mybb->input['module'] = "inplaycalendar";
                    $mybb->input['action'] = $lang->inplaycalendar_plotedit_solved;

                    log_admin_action(htmlspecialchars_uni($plotname));


                    flash_message(
                        $lang->inplaycalendar_plotedit_solved,
                        'success'
                    );


                    admin_redirect(
                        "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot"
                    );
                }
            }


            // ACP Aufbau
            $page->add_breadcrumb_item($lang->inplaycalendar_editplot);


            $page->output_header(
                $lang->inplaycalendar . " - " . $lang->inplaycalendar_overviewplot
            );


            //Übersichtsseite über aller Plots
            $sub_tabs['inplaycalendarplot'] = [
                "title" => $lang->inplaycalendar_overviewplot,
                "link" => "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot",
                "description" => $lang->inplaycalendar_overviewplot_desc
            ];


            // Plot bearbeiten
            $sub_tabs['inplaycalendar_editplot'] = [
                "title" => $lang->inplaycalendar_editplot,
                "link" => "index.php?module=config-inplaycalendar&amp;action=edit_plot",
                "description" => $lang->inplaycalendar_editplot_desc
            ];


            $page->output_nav_tabs(
                $sub_tabs,
                'inplaycalendar_editplot'
            );


            // Daten laden
            $pid = $mybb->get_input('pid', MyBB::INPUT_INT);

            $query = $db->simple_select(
                "inplayplots",
                "*",
                "pid={$pid}"
            );

            $edit_plot = $db->fetch_array($query);


            if (!empty($error)) {
                $page->output_inline_error($error);
            }


            // Formular
            $form = new Form(
                "index.php?module=config-inplaycalendar&amp;action=edit_plot",
                "post",
                "",
                1
            );


            echo $form->generate_hidden_field(
                'pid',
                $pid
            );


            $form_container = new FormContainer(
                $lang->inplaycalendar_editplot
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotname . "<em>*</em>",
                $lang->inplaycalendar_plotname_desc,
                $form->generate_text_box(
                    'plotname',
                    $edit_plot['plotname']
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotplace . "<em>*</em>",
                $lang->inplaycalendar_plotplace_desc,
                $form->generate_text_box(
                    'plotplace',
                    $edit_plot['plotplace']
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotstartdate . "<em>*</em>",
                $lang->inplaycalendar_plotstartdate_desc,
                '<input type="text" class="text_input" name="plotdatestart" value="' .
                    htmlspecialchars_uni($edit_plot['plotdatestart']) .
                    '" placeholder="YYYY-MM-DD" />'
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotenddate . "<em>*</em>",
                $lang->inplaycalendar_plotenddate_desc,
                '<input type="text" class="text_input" name="plotdateend" value="' .
                    htmlspecialchars_uni($edit_plot['plotdateend']) .
                    '" placeholder="YYYY-MM-DD" />'
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotdesc . "<em>*</em>",
                $lang->inplaycalendar_plotdesc_desc,
                $form->generate_text_area(
                    'plotdesc',
                    $edit_plot['plotdesc']
                )
            );


            $form_container->output_row(
                $lang->inplaycalendar_plotgroup,
                $lang->inplaycalendar_plotgroup_group,
                $form->generate_text_box(
                    'plotgroup',
                    $edit_plot['plotgroup']
                )
            );

            $form_container->output_row(
                $lang->inplaycalendar_plotactive,
                $lang->inplaycalendar_plotactive_desc,
                $form->generate_yes_no_radio(
                    'active',
                    $mybb->request_method == "post"
                        ? $mybb->get_input('active', MyBB::INPUT_INT)
                        : (int)$edit_plot['active']
                )
            );
            $form_container->end();


            $buttons[] = $form->generate_submit_button(
                $lang->inplaycalendar_editplot
            );


            $form->output_submit_wrapper($buttons);

            $form->end();

            $page->output_footer();

            exit;
        }
        if ($mybb->input['action'] == "delete_plot") {

            $pid = $mybb->get_input('pid', MyBB::INPUT_INT);

            $query = $db->simple_select(
                "inplayplots",
                "*",
                "pid={$pid}"
            );

            $delete_plot = $db->fetch_array($query);


            if (empty($pid)) {

                flash_message(
                    $lang->inplaycalendar_error_option,
                    'error'
                );

                admin_redirect(
                    "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot"
                );
            }


            // Cancel button pressed?
            if (isset($mybb->input['no']) && $mybb->input['no']) {

                admin_redirect(
                    "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot"
                );
            }


            if (!verify_post_check($mybb->input['my_post_key'])) {

                flash_message(
                    $lang->invalid_post_verify_key2,
                    'error'
                );

                admin_redirect(
                    "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot"
                );
            } else {


                if ($mybb->request_method == "post") {


                    $db->delete_query(
                        "inplayplots",
                        "pid={$pid}"
                    );


                    $mybb->input['module'] = "inplaycalendar";
                    $mybb->input['action'] = $lang->inplaycalendar_accept_plot_solved;


                    log_admin_action(
                        htmlspecialchars_uni($delete_plot['plotname'])
                    );


                    flash_message(
                        $lang->inplaycalendar_accept_plot_solved,
                        'success'
                    );


                    admin_redirect(
                        "index.php?module=config-inplaycalendar&amp;action=inplaycalendarplot"
                    );
                } else {


                    $page->output_confirm_action(
                        "index.php?module=config-inplaycalendar&amp;action=delete_plot&amp;pid={$pid}",
                        $lang->inplaycalendar_plot_delete_question
                    );
                }
            }
        }
    }
}

/*
 * Generiere doch bitte eine MyAlert, so dass der user informiert wird, dass sein Avatar gelöscht wurde!
 * Avatar steht natürlich mit in der Datei!
 */
function inplaycalendar_alerts()
{
    global $mybb, $lang;
    $lang->load('inplaycalendar');

    class MybbStuff_MyAlerts_Formatter_myalerts_inplaycalendar_acceptFormatter extends MybbStuff_MyAlerts_Formatter_AbstractFormatter
    {
        /**
         * Format an alert into it's output string to be used in both the main alerts listing page and the popup.
         *
         * @param MybbStuff_MyAlerts_Entity_Alert $alert The alert to format.
         *
         * @return string The formatted alert string.
         */
        public function formatAlert(MybbStuff_MyAlerts_Entity_Alert $alert, array $outputAlert)
        {
            $alertContent = $alert->getExtraDetails();
            return $this->lang->sprintf(
                $this->lang->myalerts_inplaycalendar_accept,
                $outputAlert['from_user'],
                $alertContent['eventname']
            );
        }


        /**
         * Init function called before running formatAlert(). Used to load language files and initialize other required
         * resources.
         *
         * @return void
         */
        public function init() {}

        /**
         * Build a link to an alert's content so that the system can redirect to it.
         *
         * @param MybbStuff_MyAlerts_Entity_Alert $alert The alert to build the link for.
         *
         * @return string The built alert, preferably an absolute link.
         */
        public function buildShowLink(MybbStuff_MyAlerts_Entity_Alert $alert)
        {
            $alertContent = $alert->getExtraDetails();
            return $this->mybb->settings['bburl'] . '/misc.php?action=inplaycalendar';
        }
    }

    if (class_exists('MybbStuff_MyAlerts_AlertFormatterManager')) {
        $formatterManager = MybbStuff_MyAlerts_AlertFormatterManager::getInstance();

        if (!$formatterManager) {
            $formatterManager = MybbStuff_MyAlerts_AlertFormatterManager::createInstance($mybb, $lang);
        }

        $formatterManager->registerFormatter(
            new MybbStuff_MyAlerts_Formatter_myalerts_inplaycalendar_acceptFormatter($mybb, $lang, 'myalerts_inplaycalendar_accept')
        );
    }
}
