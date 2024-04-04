<!-- start penjamin_list.html -->
<script language="javascript">
function dowhat(val)
{
	if(val=='-1')
	{
		
	}
	return false;
}
</script>
<h1>{TITLE_PENJAMIN_LIST}</h1>
<form name="keyform" id="keyform" onSubmit="return false;">
<table width="100%">
  <tr>
    <td align="center" valign="middle">
	  {Tipe_Perusahaan} : &nbsp; 
	{TIPE} &nbsp; Keyword : &nbsp;
      <input name="key" type="text"  id="key" value="{key}" size="40" onKeyPress="if(event.keyCode==13) window.location.replace('?mod=penjamin&cmd=penjamin_list&key=' + MWJ_findObj('key').value + '&ftid=' + keyform.ftid.value + '&{SID}');"> 
    &nbsp;
	<input type="button" name="Submit"  value="Submit" onClick="window.location.replace('?mod=penjamin&cmd=penjamin_list&key=' + MWJ_findObj('key').value + '&ftid=' + MWJ_findObj('ftid').value + '&{SID}');">
    </td>
  </tr>
	<tr>
    <td><font color="red">{ERRORMSG}</font></b></td>
  </tr>
</table>
</form>
<div class="listing">
<table width="100%"   >
  <thead> 
    <tr><th width="50" align="center">{NO}</th>
      <th align="center" width="110">{TARIFF_GROUP}</th>
      <th align="center" width="110">{FIRM_TYPE}</th>
    <th width="118" align="center">{FIRM_NAME}</th>
    <th width="139" align="center">{FIRM_ANAK}</th>
    <th width="81" align="center">{ADDR}</th>
    <th width="152" align="center">{PHONE_MAIN}</th>
    <th width="126" align="center">{FAX_MAIN}</th>
		<th width="185" align="center">{CONTACT_PERSON}</th>
    <th width="98" align="center">{FUNGSI}</th>
  </thead>
  <!-- BEGIN DYNAMIC BLOCK: penjamin -->
  <tr> 
    <td align="center">{VNO}&nbsp;</td>
    <td align="center">{VTARIF_GROUP}&nbsp;</td>
    <td align="center">{VFIRM_TYPE}&nbsp;</td>
    <td onClick="NewWindow(this.href,'detail_penjamin','600','450','auto');return false;" class="lightblue">{VFIRM_NAME}</a>&nbsp;</td>
    <td>
	<a href="" onClick="NewWindow(this.href,'detail_penjamin','600','450','auto');return false;">{VFIRM_ANAK}</a>&nbsp;</td>
    <td align="center">{VADDR}&nbsp;</td>
    <td align="center">{VPHONE_MAIN}&nbsp;</td>
    <td align="center">{VFAX_MAIN}&nbsp;</td>
		<td align="center">{VCONTACT_PERSON}&nbsp;</td>
    <td align="center">
	  <a href=""><img src="images/icon/note.gif" alt="Edit Data" width="15" height="15"  align="absmiddle"></a>&nbsp;
	  <a href="" onClick="javascript: popFullScreen(this.href); return false;"><img src="images/icon/data_medis.gif" alt="{Penjaminan_layanan}" width="15" height="15"  align="absmiddle"></a>&nbsp;
      <a href="" onClick="return confirm('{Hapus_Data_Penjamin_ini} ?');"><img src="images/icon/cancel_admission.gif" alt="{Hapus} Data" width="15" height="15"  align="absmiddle"></a></td>
  </tr>
  <!-- END DYNAMIC BLOCK: penjamin -->
	<tfoot>
		<td colspan="10" align="right">&nbsp;{PREVNEXT}&nbsp;</td>
	</tfoot>
</table>
</div>
	 <BR>
	<form action="" method="post">
	<input type="hidden" name="action" value="add">
<input name="submit" type="submit"   value="{TAMBAH}">
  </form>
<!-- end penjamin_list.html -->
