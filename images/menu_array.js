menunum=0;menus=new Array();_d=document;function addmenu(){menunum++;menus[menunum]=menu;}function dumpmenus(){mt="<scr"+"ipt language=javascript>";for(a=1;a<menus.length;a++){mt+=" menu"+a+"=menus["+a+"];"}mt+="<\/scr"+"ipt>";_d.write(mt)}

////////////////////////////////////
// Editable properties START here //
////////////////////////////////////

// Special effect string for IE5.5 or above please visit http://www.milonic.co.uk/menu/filters_sample.php for more filters
effect = "Fade(duration=0.2);Alpha(style=0,opacity=88);Shadow(color='#777777', Direction=135, Strength=5)"


timegap=500			// The time delay for menus to remain visible
followspeed=5		// Follow Scrolling speed
followrate=40		// Follow Scrolling Rate
suboffset_top=6;	// Sub menu offset Top position 
suboffset_left=6;	// Sub menu offset Left position
closeOnClick = true

style1=[			// style1 is an array of properties. You can have as many property arrays as you need. This means that menus can have their own style.
"white",				// Mouse Off Font Color
"4491C5",			// Mouse Off Background Color
"ffebdc",			// Mouse On Font Color
"2C75A7",			// Mouse On Background Color
"FFFFFF",			// Menu Border Color 
11,					// Font Size in pixels
"normal",			// Font Style (italic or normal)
"bold",				// Font Weight (bold or normal)
"Verdana, Arial",	// Font Name
2,					// Menu Item Padding
"images/arrow.gif",		// Sub Menu Image (Leave this blank if not needed)
,					// 3D Border & Separator bar
"000000",			// 3D High Color
"000000",			// 3D Low Color
"white",			// Current Page Item Font Color (leave this blank to disable)
"0E4F7A",				// Current Page Item Background Color (leave this blank to disable)
"",		// Top Bar image (Leave this blank to disable)
"ffffff",			// Menu Header Font Color (Leave blank if headers are not needed)
"000099",			// Menu Header Background Color (Leave blank if headers are not needed)
"FFFFFF",				// Menu Item Separator Color
]


addmenu(menu=[		// This is the array that contains your menu properties and details
"mainmenu",			// Menu Name - This is needed in order for the menu to be called
119,					// Menu Top - The Top position of the menu in pixels
12,				// Menu Left - The Left position of the menu in pixels
,					// Menu Width - Menus width in pixels
,					// Menu Border Width 
,					// Screen Position - here you can use "center;left;right;middle;top;bottom" or a combination of "center:middle"
style1,				// Properties Array - this is set higher up, as above
1,					// Always Visible - allows the menu item to be visible at all time (1=on/0=off)
"left",				// Alignment - sets the menu elements text alignment, values valid here are: left, right or center
,					// Filter - Text variable for setting transitional effects on menu activation - see above for more info
,					// Follow Scrolling - Tells the menu item to follow the user down the screen (visible at all times) (1=on/0=off)
1, 					// Horizontal Menu - Tells the menu to become horizontal instead of top to bottom style (1=on/0=off)
,					// Keep Alive - Keeps the menu visible until the user moves over another menu or clicks elsewhere on the page (1=on/0=off)
,					// Position of TOP sub image left:center:right
,					// Set the Overall Width of Horizontal Menu to 100% and height to the specified amount (Leave blank to disable)
,					// Right To Left - Used in Hebrew for example. (1=on/0=off)
,					// Open the Menus OnClick - leave blank for OnMouseover (1=on/0=off)
,					// ID of the div you want to hide on MouseOver (useful for hiding form elements)
,					// Background image for menu when BGColor set to transparent.
,					// Scrollable Menu
,					// Reserved for future use
,"Home&nbsp","knowledge1.php",,"",1 // "Description Text", "URL", "Alternate URL", "Status", "Separator Bar"
//,"&nbsp;Data Project&nbsp;&nbsp;","proyek.php",,"",1
,"&nbsp;Knowledge Base&nbsp;&nbsp;","show-menu=km",,"",1
,"&nbsp;Global Search&nbsp;&nbsp;","search.php",,"",1
<?php
if ($clevel == 1)
{
?>
//,"&nbsp;Administrasi PIC SBU&nbsp;&nbsp;","admin_sbu.php",,"",1
,"&nbsp;Administrasi PIC&nbsp;&nbsp;","show-menu=adm",,"",1
,"&nbsp;Setup&nbsp;&nbsp;","show-menu=set",,"",1
<?php
}
?>
])

	addmenu(menu=["km",,,180,1,"",style1,,"left",effect,,,,,,,,,,,,
	,"Benchmarking","benchmarking.php",,,1
	,"Best Practice","best.php",,,1
	,"Enterprise Data","enterprise.php",,,1
	,"Experience","experience.php",,,1
	,"Idea / Inovasi","ide.php",,,1
	,"Kebijakan &amp; Prosedur","kebijakan.php",,,1
	/* ,"Kompetensi","kompetensi.php",,,1 */
	,"IK &amp; Standard","ik.php",,,1
	,"Library","library.php",,,1
	,"Data Project","proyek.php",,,1
	,"Metode Kerja","metode.php",,,1
	])
	<?php
if ($clevel == 1)
{
?>
	addmenu(menu=["adm",,,180,1,"",style1,,"left",effect,,,,,,,,,,,,
	,"Administrasi PIC SBU","admin_sbu.php",,,1
	,"Administrasi PIC MENG","admin_meng.php",,,1
	])
	addmenu(menu=["set",,,180,1,"",style1,,"left",effect,,,,,,,,,,,,
	,"Hot News","news.php",,,1
	,"Events","events.php",,,1
	])
	<?php
}
?>	
dumpmenus()
