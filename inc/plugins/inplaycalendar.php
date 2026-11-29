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
        "compatibility" => "18*"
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
    find_replace_templatesets("editpost", "#" . preg_quote('{$prefixselect}') . "#i", '{$prefixselect}c);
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
    $inplaycalendar_settings_peeker = ($mybb->get_input('gid', MyBB::INPUT_INT) == ($group['gid'] ?? 0)) && ($mybb->request_method != 'post');
}
function inplaycalendar_settings_peek(&$peekers)
{
    global $mybb, $inplaycalendar_settings_peeker;

    if (!empty($inplaycalendar_settings_peeker)) {
        $peekers[] = 'new Peeker($(".setting_ic_newyear"), $("#row_setting_ic_secondyear"),/1/,true)';
        $peekers[] = 'new Peeker($(".setting_ic_birthday"), $("#row_setting_ic_birthday_fid"),/1/,true)';
        $peekers[] = 'new Peeker($(".setting_ic_birthday"), $("#row_setting_ic_birthday_format"),/1/,true)';
        $peekers[] = 'new Peeker($(".setting_ic_show_indexcalendar"), $("#row_setting_ic_indexcalendar"),/1/,true)';
    }
}

// Gruppenbearbeitung


function inplaycalendar_usergroup_permission()
{
    global $mybb, $lang, $form, $form_container, $run_module;
    $lang->load('inplaycalendar');
    if ($run_module == 'user' && !empty($form_container->_title) && !empty($lang->misc) && $form_container->_title == $lang->misc) {
        $inplaycalendar_options = array(
            $form->generate_check_box('canaddevent', 1, $lang->inplaycalendar_canaddevent, array("checked" => !empty($mybb->input['canaddevent']))),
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
function inplaycalendar_month_names()
{
    global $lang;
    return array(1 => $lang->ic_january, 2 => $lang->ic_february, 3 => $lang->ic_march, 4 => $lang->ic_april, 5 => $lang->ic_may, 6 => $lang->ic_june, 7 => $lang->ic_july, 8 => $lang->ic_august, 9 => $lang->ic_september, 10 => $lang->ic_october, 11 => $lang->ic_november, 12 => $lang->ic_december);
}

function inplaycalendar_year($value)
{
    $year = (int)$value;
    return $year >= 1 && $year <= 9999 ? $year : (int)date('Y');
}

function inplaycalendar_scene_visible($scene)
{
    global $mybb;
    if ((int)($scene['visible'] ?? 0) !== 1) { return false; }
    $fid = (int)$scene['fid'];
    $forum = get_forum($fid);
    $permissions = forum_permissions($fid);
    if (!$forum || empty($permissions['canview']) || empty($permissions['canviewthreads'])) { return false; }
    if (!empty($permissions['canonlyviewownthreads']) && (int)$scene['uid'] !== (int)$mybb->user['uid'] && !is_moderator($fid)) { return false; }
    foreach (array_unique(array_merge(array($fid), array_map('intval', explode(',', $forum['parentlist'])))) as $parent) {
        if ($parent && !empty(get_forum($parent)['password'])) { return false; }
    }
    return true;
}

function inplaycalendar_character_links($value)
{
    global $db;
    static $users = array();
    $links = array();
    foreach (array_unique(array_map('trim', explode(',', (string)$value))) as $chara) {
        if ($chara === '') { continue; }
        if (!array_key_exists($chara, $users)) {
            $name = $db->escape_string($chara);
            $users[$chara] = $db->fetch_array($db->simple_select('users', 'uid,username,usergroup,displaygroup', "username = '{$name}'"));
        }
        $row = $users[$chara];
        $links[] = $row ? build_profile_link(format_name(htmlspecialchars_uni($row['username']), $row['usergroup'], $row['displaygroup']), (int)$row['uid']) : htmlspecialchars_uni($chara);
    }
    return implode(' • ', $links);
}

function inplaycalendar_birthdays()
{
    global $db, $mybb;
    static $birthdays = null;
    if ($birthdays !== null) { return $birthdays; }
    $birthdays = array();
    $custom = (int)$mybb->settings['ic_birthday'] === 1;
    $field = (string)$mybb->settings['ic_birthday_fid'];
    $format = (int)$mybb->settings['ic_birthday_format'];
    if ($custom && (!preg_match('/^fid[0-9]+$/D', $field) || !$db->field_exists($field, 'userfields') || !in_array($format, array(0,1,2), true))) { return $birthdays; }
    $column = $custom ? "uf.{$field}" : 'u.birthday';
    $join = $custom ? " INNER JOIN " . TABLE_PREFIX . "userfields uf ON u.uid = uf.ufid" : '';
    $query = $db->query("SELECT u.uid,u.username,u.usergroup,u.displaygroup,{$column} AS birthdate FROM " . TABLE_PREFIX . "users u{$join} WHERE {$column} <> '' ORDER BY u.username ASC");
    while ($row = $db->fetch_array($query)) {
        $value = trim($row['birthdate']);
        $separator = $custom && $format === 0 ? '.' : '-';
        $parts = explode($separator, $value);
        if (count($parts) !== 3 || !ctype_digit($parts[0]) || !ctype_digit($parts[1]) || !ctype_digit($parts[2])) { continue; }
        if ($custom && $format === 2) { list($year, $month, $day) = array_map('intval', $parts); }
        else { list($day, $month, $year) = array_map('intval', $parts); }
        if (!checkdate($month, $day, $year)) { continue; }
        $row['birthyear'] = $year;
        $birthdays[sprintf('%02d-%02d', $month, $day)][] = $row;
    }
    return $birthdays;
}

function inplaycalendar_render_months(array $months, $include_year = false)
{
    global $db, $templates, $lang;
    if (!$months) { return ''; }
    $montharray = inplaycalendar_month_names();
    $ranges = array();
    foreach ($months as $pair) {
        list($inplayyear, $month) = $pair;
        $start = sprintf('%04d-%02d-01', $inplayyear, $month);
        $end = sprintf('%04d-%02d-%02d', $inplayyear, $month, (int)date('t', strtotime($start)));
        $ranges[] = array($start, $end);
    }
    $starts = array_column($ranges, 0);
    $ends = array_column($ranges, 1);
    $first = min($starts);
    $last = max($ends);
    $scenes_by_date = array();
    if ($db->field_exists('date', 'threads') && $db->field_exists('charas', 'threads') && $db->field_exists('place', 'threads')) {
        $query = $db->simple_select('threads', 'tid,fid,uid,visible,subject,date,place,charas', "date BETWEEN '{$first}' AND '{$last}' AND visible = 1", array('order_by' => 'subject'));
        while ($scene = $db->fetch_array($query)) {
            if (inplaycalendar_scene_visible($scene)) { $scenes_by_date[$scene['date']][] = $scene; }
        }
    }
    $events_list = $plots_list = array();
    $query = $db->simple_select('inplayevents', '*', "eventdatestart <= '{$last}' AND eventdateend >= '{$first}' AND ok = 1");
    while ($event = $db->fetch_array($query)) { $events_list[] = $event; }
    $query = $db->simple_select('inplayplots', '*', "plotdatestart <= '{$last}' AND plotdateend >= '{$first}'");
    while ($plot = $db->fetch_array($query)) { $plots_list[] = $plot; }
    $birthdays = inplaycalendar_birthdays();
    $inplay_month = '';
    foreach ($months as $pair) {
        list($inplayyear, $month) = $pair;
        $monthname = $montharray[$month] . ($include_year ? ' ' . $inplayyear : '');
        $monthcount = sprintf('%02d', $month);
        $start = sprintf('%04d-%02d-01', $inplayyear, $month);
        $countdays = (int)date('t', strtotime($start));
        $firstweekday = (int)date('N', strtotime($start));
        $days = str_repeat('<div class="calendar-day empty"></div>', $firstweekday - 1);
        for ($day = 1; $day <= $countdays; $day++) {
            $daycount = sprintf('%02d', $day);
            $inplaydate = sprintf('%04d-%02d-%02d', $inplayyear, $month, $day);
            $theday = $daycount . $monthcount . $inplayyear . ($include_year ? '_global' : '_overview');
            $today = $daycount . '.' . $monthcount . '.' . $inplayyear;
            $scenes = $birthdaycharas = $inplayevents = $inplayplots = '';
            $inplayscenes = $birthday = $events = $plots = '';
            foreach ($scenes_by_date[$inplaydate] ?? array() as $scene) {
                $scenetitle = "<a href='showthread.php?tid=" . (int)$scene['tid'] . "'>" . htmlspecialchars_uni($scene['subject']) . "</a>";
                $scenedate = $today;
                $sceneplace = htmlspecialchars_uni($scene['place']);
                $scenecharas = inplaycalendar_character_links($scene['charas']);
                eval('$scenes .= "' . $templates->get('inplaycalendar_scenes') . '";');
                $inplayscenes = 'ic_scenes';
            }
            foreach ($birthdays[$monthcount . '-' . $daycount] ?? array() as $chara) {
                if ($chara['birthyear'] > $inplayyear) { continue; }
                $charaname = build_profile_link(format_name(htmlspecialchars_uni($chara['username']), $chara['usergroup'], $chara['displaygroup']), (int)$chara['uid']);
                $charaage = ($inplayyear - $chara['birthyear']) . ' Jahre';
                eval('$birthdaycharas .= "' . $templates->get('inplaycalendar_birthday') . '";');
                $birthday = 'ic_birthday';
            }
            foreach ($events_list as $event) {
                if ($event['eventdatestart'] > $inplaydate || $event['eventdateend'] < $inplaydate) { continue; }
                $eventname = htmlspecialchars_uni($event['eventname']);
                $eventplace = $lang->sprintf($lang->ic_eventplotplace, htmlspecialchars_uni($event['eventplace']));
                eval('$inplayevents .= "' . $templates->get('inplaycalendar_events') . '";');
                $events = 'ic_events';
            }
            foreach ($plots_list as $plot) {
                if ($plot['plotdatestart'] > $inplaydate || $plot['plotdateend'] < $inplaydate) { continue; }
                $plotname = htmlspecialchars_uni($plot['plotname']);
                $plotplace = $lang->sprintf($lang->ic_eventplotplace, htmlspecialchars_uni($plot['plotplace']));
                eval('$inplayplots .= "' . $templates->get('inplaycalendar_plots') . '";');
                $plots = 'ic_plots';
            }
            $style = $birthday . ' ' . $inplayscenes . ' ' . $plots . ' ' . $events;
            $status = trim($style) !== '' ? 'true' : 'false';
            if ($status === 'true') { eval('$days .= "' . $templates->get('inplaycalendar_day_popup') . '";'); }
            else { eval('$days .= "' . $templates->get('inplaycalendar_day') . '";'); }
        }
        eval('$inplay_month .= "' . $templates->get('inplaycalendar_month') . '";');
    }
    return $inplay_month;
}

function inplaycalendar_misc()
{
    global $mybb, $templates, $lang, $header, $headerinclude, $footer, $theme, $db, $parser, $style, $eventmenu_bit, $plotmenu, $firstday;
    if (!in_array($mybb->get_input('action'), array('inplaycalendar','allevents','allplots','addevent'), true)) { return; }
    $eventmenu_bit = $plotmenu_active = $plotmenu_noactive = $addeventmenu = $plotscenes = '';
    $allplotsactive = $calendaractive = $alleventsactive = '';
    $lang->load('inplaycalendar');

    $newyear = $mybb->settings['ic_newyear'];
    $inplayyear = $mybb->settings['ic_year'];
    $secondyear = $mybb->settings['ic_secondyear'];
    $whichbirthday = $mybb->settings['ic_birthday'];
    $birthdayfid = $mybb->settings['ic_birthday_fid'];
    $inplayinplayscenes = (int)($mybb->settings['ipt_inplay_id'] ?? 0);
    $archiveinplayscenes = (int)($mybb->settings['ipt_archive_id'] ?? 0);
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
                $requested = $mybb->get_input('year', MyBB::INPUT_INT);
                if (in_array($requested, array((int)$inplayyear, (int)$secondyear), true)) { $inplayyear = $requested; }
            }
        }
        // Do something, for example I'll create a page using the hello_world_template
        $inplaycalendartitle = $lang->sprintf($lang->ic_inplaycalendaryear, $inplayyear);
        // Add a breadcrumb
        add_breadcrumb($inplaycalendartitle, "misc.php?action=inplaycalendar");

        $months = array();
        for ($month = 1; $month <= 12; $month++) {
            $months[] = array(inplaycalendar_year($inplayyear), $month);
        }
        $inplay_month = inplaycalendar_render_months($months);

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
            $eventname = htmlspecialchars_uni($row['eventname']);
            eval("\$eventmenu_bit.= \"" . $templates->get("inplaycalendar_eventmenu_bit") . "\";");
        }


        if (!empty($mybb->usergroup['canaddevent']) && $mybb->user['uid'] != 0) {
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

            $eventid = $mybb->get_input('eventid', MyBB::INPUT_INT);

            $get_event = $db->query("SELECT *
              FROM " . TABLE_PREFIX . "inplayevents
        where ok = 1
        AND eid = '{$eventid}'
        ");

            $row = $db->fetch_array($get_event);
            if (!$row) { error('Dieses Event wurde nicht gefunden.'); }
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

            $eventname = htmlspecialchars_uni($row['eventname']);
            $eventdate = $lang->sprintf($lang->ic_eventdate, $eventstart, $eventend);
            $eventgroup = $lang->sprintf($lang->ic_eventshowgroup, htmlspecialchars_uni($row['eventgroup']));
            $eventplace = $lang->sprintf($lang->ic_eventshowplace, htmlspecialchars_uni($row['eventplace']));
            $eventdesc = $parser->parse_message($row['eventdesc'], array_merge($options, array("allow_html" => 0)));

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
        if (empty($mybb->usergroup['canaddevent']) || empty($mybb->user['uid'])) {
            error_no_permission();
        }


        // Add a breadcrumb
        add_breadcrumb($lang->ic_addevent, "misc.php?action=addevent");

        $all_activemonth = $mybb->settings['ic_month'];
        $firstmonth = array_map('trim', explode(',', $all_activemonth));

        $firstday = $fristday = sprintf('%04d-%02d-01', (int)$inplayyear, (int)($firstmonth[0] ?? 1));

        if ($mybb->request_method === 'post' && isset($mybb->input['submitevent'])) {
            verify_post_check($mybb->get_input('my_post_key'));
            $start = $mybb->get_input('startdate');
            $end = $mybb->get_input('enddate');
            if (trim($mybb->get_input('eventname')) === '' || !inplaycalendar_date_valid($start) || !inplaycalendar_date_valid($end) || $start > $end) { error('Bitte gib einen gültigen Zeitraum ein.'); }

            $new_event = array(
                "eventname" => $db->escape_string($mybb->get_input('eventname')),
                "eventplace" =>  $db->escape_string($mybb->get_input('eventplace')),
                "eventdatestart" => $db->escape_string($start),
                "eventdateend" => $db->escape_string($end),
                "eventdesc" => $db->escape_string($mybb->get_input('eventdesc')),
                "eventgroup" =>  $db->escape_string($mybb->get_input('eventgroup')),
                "uid" => (int)$mybb->user['uid'],
                "ok" => 0
            );

            $db->insert_query("inplayevents", $new_event);
            redirect("misc.php?action=addevent");
        }

        eval("\$menu = \"" . $templates->get("inplaycalendar_menu") . "\";");
        eval("\$page = \"" . $templates->get("inplaycalendar_addevent") . "\";");
        $page = inplaycalendar_form_tokens($page, "misc.php?action=addevent");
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
            $plotname = htmlspecialchars_uni($row['plotname']);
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
            if ($plotscenes === '') { $plotscenes = $lang->ic_noscenes; }
            eval("\$showplot = \"" . $templates->get("inplaycalendar_welcome") . "\";");
        } else {

            $plotid = $mybb->get_input('plotid', MyBB::INPUT_INT);

            $get_plot = $db->query("SELECT *
              FROM " . TABLE_PREFIX . "inplayplots
        where pid = '{$plotid}'
        ");

            $row = $db->fetch_array($get_plot);
            if (!$row) { error('Dieser Plot wurde nicht gefunden.'); }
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

            $plotname = htmlspecialchars_uni($row['plotname']);
            $plotdate = $lang->sprintf($lang->ic_plotdate, $plotstart, $plotend);
            $plotgroup = $lang->sprintf($lang->ic_plotshowgroup, htmlspecialchars_uni($row['plotgroup']));
            $plotplace = $lang->sprintf($lang->ic_plotshowplace, htmlspecialchars_uni($row['plotplace']));
            $plotdesc = $parser->parse_message($row['plotdesc'], $options);

            $plottitle = $lang->sprintf($lang->ic_plottitle, $plotname);

            $get_scenes = $db->query("SELECT *
            FROM " . TABLE_PREFIX . "threads t
            where plotid = '{$plotid}' AND visible = 1
            ");


            if ($db->num_rows($get_scenes) == 0) {
                $plotscenes = $lang->ic_noscenes;
            } else {
                while ($scene = $db->fetch_array($get_scenes)) {
                    if (!inplaycalendar_scene_visible($scene)) { continue; }
                    $scenetitle = "";
                    $scenecharas = "";
                    $sceneinfos = "";

                    $tid = $scene['tid'];
                    $scenetitle = "<a href='showthread.php?tid={$tid}'>" . htmlspecialchars_uni($scene['subject']) . "</a>";

                    $scenecharas = inplaycalendar_character_links($scene['charas']);

                    $scenedate = date("d.m.Y", strtotime($scene['date']));
                    $sceneplace = htmlspecialchars_uni($scene['place']);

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
    $inplaycalendar = $inplaycalendar_index = $inplaycalendar_alert = '';
    $lang->load('inplaycalendar');
    $all_activemonth = $mybb->settings['ic_month'];
    $newyear = $mybb->settings['ic_newyear'];
    $inplayyear = $mybb->settings['ic_year'];
    $secondyear = $mybb->settings['ic_secondyear'];
    $whichbirthday = $mybb->settings['ic_birthday'];
    $birthdayfid = $mybb->settings['ic_birthday_fid'];
    $birthdayformat = $mybb->settings['ic_birthday_format'];

    $months = array();
    $activemontharray = array_values(array_unique(array_filter(array_map('intval', explode(',', $all_activemonth)), function ($month) { return $month >= 1 && $month <= 12; })));
    $current_year = inplaycalendar_year($inplayyear);
    $previous = 0;
    foreach ($activemontharray as $month) {
        if ($newyear == 1 && $previous && $month < $previous) { $current_year = inplaycalendar_year($secondyear); }
        $months[] = array($current_year, $month);
        $previous = $month;
    }
    $inplay_month = inplaycalendar_render_months($months, true);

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

        if (is_array($forum) && ($forum['fid'] ?? 0) == $cat_id) {
            $forum['calendar'] = $inplaycalendar_index;
        }
    }
    return $forum;
}

// Play einer neuen Szene zuordnen
function inplaycalendar_is_scene_forum($forum, $archive = false)
{
    global $mybb;
    $parents = array_map('intval', explode(',', (string)($forum['parentlist'] ?? '')));
    $parents[] = (int)($forum['fid'] ?? 0);
    $inplay = (int)($mybb->settings['ipt_inplay_id'] ?? 0);
    $archive_id = (int)($mybb->settings['ipt_archive_id'] ?? 0);
    return ($inplay && in_array($inplay, $parents, true)) || ($archive && $archive_id && in_array($archive_id, $parents, true));
}

function inplaycalendar_plot_options($selected_plot)
{
    global $db;
    $options = '';
    $query = $db->simple_select('inplayplots', 'pid,plotname', "active = 1 OR pid = " . (int)$selected_plot, array('order_by' => 'plotname'));
    while ($row = $db->fetch_array($query)) {
        $pid = (int)$row['pid'];
        $selected = $pid === (int)$selected_plot ? ' selected="selected"' : '';
        $options .= '<option value="' . $pid . '"' . $selected . '>' . htmlspecialchars_uni($row['plotname']) . '</option>';
    }
    return $options;
}

function inplaycalendar_newscene()
{
    global $mybb, $forum, $templates, $lang, $options, $inplaycalendar_plot;
    $inplaycalendar_plot = '';
    if (!inplaycalendar_is_scene_forum($forum)) { return; }
    $lang->load('inplaycalendar');
    $options = inplaycalendar_plot_options($mybb->get_input('plot', MyBB::INPUT_INT));
    eval("\$inplaycalendar_plot = \"" . $templates->get("inplaycalendar_thread") . "\";");
}

function inplaycalendar_newscene_do()
{
    global $db, $mybb, $tid, $forum;
    if (!inplaycalendar_is_scene_forum($forum) || !isset($mybb->input['plot'])) { return; }
    $plotid = $mybb->get_input('plot', MyBB::INPUT_INT);
    $tid = (int)$tid;
    if ($plotid && !$db->fetch_field($db->simple_select('inplayplots', 'pid', "pid = {$plotid} AND active = 1"), 'pid')) { $plotid = 0; }
    $db->update_query('threads', array('plotid' => $plotid), "tid = {$tid}");
}

function inplaycalendar_editscene()
{
    global $mybb, $forum, $thread, $templates, $lang, $post_errors, $options, $inplaycalendar_plot;
    $inplaycalendar_plot = '';
    if (!inplaycalendar_is_scene_forum($forum, true) || (int)$thread['firstpost'] !== $mybb->get_input('pid', MyBB::INPUT_INT)) { return; }
    $lang->load('inplaycalendar');
    $selected_plot = ($mybb->get_input('previewpost') || !empty($post_errors)) ? $mybb->get_input('plot', MyBB::INPUT_INT) : (int)$thread['plotid'];
    $options = inplaycalendar_plot_options($selected_plot);
    eval("\$inplaycalendar_plot = \"" . $templates->get("inplaycalendar_thread") . "\";");
}

function inplaycalendar_editscene_do()
{
    global $mybb, $forum, $thread, $db;
    if (!inplaycalendar_is_scene_forum($forum, true) || (int)$thread['firstpost'] !== $mybb->get_input('pid', MyBB::INPUT_INT) || !isset($mybb->input['plot'])) { return; }
    $plotid = $mybb->get_input('plot', MyBB::INPUT_INT);
    if ($plotid && !$db->fetch_field($db->simple_select('inplayplots', 'pid', "pid = {$plotid} AND (active = 1 OR pid = " . (int)$thread['plotid'] . ")"), 'pid')) { return; }
    $tid = (int)$thread['tid'];
    $db->update_query('threads', array('plotid' => $plotid), "tid = {$tid}");
}

function inplaycalendar_form_tokens($html, $action)
{
    global $mybb;
    $pattern = '/(<form\b[^>]*action=["\']' . preg_quote($action, '/') . '["\'][^>]*>)/i';
    return preg_replace($pattern, '$1<input type="hidden" name="my_post_key" value="' . htmlspecialchars_uni($mybb->post_code) . '" />', $html);
}

function inplaycalendar_date_valid($value)
{
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) { return false; }
    list($year,$month,$day) = array_map('intval', explode('-', $value));
    return checkdate($month,$day,$year);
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
    global $mybb, $templates, $lang, $header, $headerinclude, $footer, $db, $page, $modcp_nav, $theme, $parser, $pmhandler,  $session;
    if ($mybb->get_input('action') !== 'events') { return; }
    if (empty($mybb->user['uid']) || empty($mybb->usergroup['canmodcp'])) { error_no_permission(); }
    $openevents = "";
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
            $eventname = htmlspecialchars_uni($row['eventname']);
            $eventdate = $lang->sprintf($lang->ic_eventdate, $eventstart, $eventend);
            $eventgroup = $lang->sprintf($lang->ic_eventshowgroup, htmlspecialchars_uni($row['eventgroup']));
            $eventplace = $lang->sprintf($lang->ic_eventshowplace, htmlspecialchars_uni($row['eventplace']));
            $eventdesc = $parser->parse_message($row['eventdesc'], array_merge($options, array("allow_html" => 0)));
            eval("\$openevents .= \"" . $templates->get("inplaycalendar_modcp_events") . "\";");
        }

        if ($mybb->request_method === 'post' && isset($mybb->input['acceptevent'])) {
            verify_post_check($mybb->get_input('my_post_key'));
            $eid = 0;
            $eventname = "";
            $uid = 0;
            $eid = $mybb->get_input('eid', MyBB::INPUT_INT);

            $get_event = $db->fetch_array($db->simple_select("inplayevents", "*", "eid = {$eid} AND ok = 0"));
            if (!$get_event) { error_no_permission(); }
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

        if ($mybb->request_method === 'post' && isset($mybb->input['denyevent'])) {
            verify_post_check($mybb->get_input('my_post_key'));
            $eid = 0;
            $eventname = "";
            $uid = 0;
            $reason = "";
            $eventdesc = "";

            $eid = $mybb->get_input('eid', MyBB::INPUT_INT);
            $get_event = $db->fetch_array($db->simple_select("inplayevents", "*", "eid = {$eid} AND ok = 0"));
            if (!$get_event) { error_no_permission(); }
            $eventname = $db->escape_string($get_event['eventname']);
            $uid = $get_event['uid'];
            $reason = $db->escape_string($mybb->get_input('reason'));
            $eventname = $get_event['eventname'];
            $eventdesc = $parser->parse_message($get_event['eventdesc'], array_merge($options, array("allow_html" => 0)));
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
        $page = inplaycalendar_form_tokens($page, "modcp.php?action=events");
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
        if ($mybb->get_input('action') == "inplaycalendarevent") {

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

        if ($mybb->get_input('action') == "add_event") {

            if ($mybb->request_method == "post") {
                verify_post_check($mybb->get_input('my_post_key'));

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


                if ($start && $end && $start > $end) { $error[] = 'Das Enddatum darf nicht vor dem Startdatum liegen.'; }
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
        if ($mybb->get_input('action') == "edit_event") {

            $error = [];

            if ($mybb->request_method == "post") {
                verify_post_check($mybb->get_input('my_post_key'));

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


                if ($start && $end && $start > $end) { $error[] = 'Das Enddatum darf nicht vor dem Startdatum liegen.'; }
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
            if (!$edit_event) { admin_redirect("index.php?module=config-inplaycalendar&action=inplaycalendarevent"); }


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
        if ($mybb->get_input('action') == "delete_event") {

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


            if (!verify_post_check($mybb->get_input('my_post_key'), true)) {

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
        if ($mybb->get_input('action') == "inplaycalendarplot") {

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

        if ($mybb->get_input('action') == "add_plot") {

            if ($mybb->request_method == "post") {
                verify_post_check($mybb->get_input('my_post_key'));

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


                if ($start && $end && $start > $end) { $error[] = 'Das Enddatum darf nicht vor dem Startdatum liegen.'; }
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
        if ($mybb->get_input('action') == "edit_plot") {

            $error = [];

            if ($mybb->request_method == "post") {
                verify_post_check($mybb->get_input('my_post_key'));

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


                if ($start && $end && $start > $end) { $error[] = 'Das Enddatum darf nicht vor dem Startdatum liegen.'; }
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
            if (!$edit_plot) { admin_redirect("index.php?module=config-inplaycalendar&action=inplaycalendarplot"); }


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
        if ($mybb->get_input('action') == "delete_plot") {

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


            if (!verify_post_check($mybb->get_input('my_post_key'), true)) {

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
