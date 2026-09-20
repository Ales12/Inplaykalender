# Inplaykalender
Hier kannst du einen Inplaykalender in deinen Forum anzeigen lassen. Hierbei ist es möglich, dass es entweder im Headerbereich oder im Index angezeigt wird. Dies kann im ACP eingestellt werden. Es gibt auch verschiedene Einstellungen Geburtstage auszulesen. 

## Plugins die installiert sein müssen
 - [Inplaytracker 2.0 by Ales](https://github.com/Ales12/inplaytracker-2.0)
- [messagersystem by Ales](https://github.com/Ales12/messagersystem)
- MyAlert
  
 <br />
## Variabeln
**editpost**<br />
``{$inplaycalendar_plot}``
**forumbit_depth1_cat**<br />
``{$forum['calendar']}``
**header**<br />
``{$inplaycalendar_alert}``
``{$inplaycalendar}``
**newthread**<br />
``}{$inplaycalendar_plot}``

<br />
## css
**inplaycalendar.css**
```:root{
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
}```
