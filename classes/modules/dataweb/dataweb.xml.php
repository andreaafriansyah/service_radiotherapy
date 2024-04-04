<?xml version="1.0"?>
<!-- (required to hide content) <?php /* -->
<autoweb>
	<section name="view">
		<sql name="view">SELECT sidenews.*,Name FROM sidenews,member WHERE sidenews.oleh=member.ID AND kategori_id=1 ORDER BY tanggal DESC</sql>
		<field name="judul" id="snid">Judul</field>
		<field name="Name">Reporter</field>
		<field name="tanggal">Tgl Posting</field>
		<field name="[delete]" delete_id="snid"> (cmd) </field>
		<param name="PAGETITLE">View OzInside</param>
	</section>
	<section name="edit">
		<sql name="edit" id="snid">SELECT * FROM sidenews WHERE snid='%s'</sql>
		<noinput name="snid">No</noinput>
		<input name="snid" type="hidden"></input>
		<input name="judul" type="text">Judul</input>
		<input name="tanggal" type="text">Tgl Posting</input>
		<input name="deskripsi" type="textarea">Deskripsi</input>
		<input name="isi" type="textarea">Detail</input>
		<param name="PAGETITLE">Edit OzInside</param>
		<param name="ACT">act_edit</param>
	</section>
  <section name="saveedit">
    <sql name="saveedit" id="no">SELECT * FROM artikel WHERE no='%s'</sql>
    <update name="no"></update>
    <update name="judul"></update>
    <update name="author"></update>
    <update name="email"></update>
    <update name="last"></update>
    <param name="CALLER">editemp</param>
  </section>
	<section name="plus">
		<sql name="plus" id="no">SELECT * FROM artikel</sql>
		<input name="judul" type="text">Judul</input>
		<input name="author" type="text">Author</input>
		<input name="email" type="text">Email</input>
		<input name="last" type="text">Tgl Posting</input>
		<input name="sources" type="textarea">Sources</input>
		<input name="deskripsi" type="textarea">Deskripsi</input>
		<param name="PAGETITLE">Add Article</param>
		<param name="ACT">act_add</param>
	</section>
	<section name="editnext">
		<sql name="editnext" id="pid">SELECT * FROM artikel WHERE no='%s'</sql>
		<noinput name="judul">Judul</noinput>
		<noinput name="author">Author</noinput>
		<noinput name="email">Email</noinput>
		<noinput name="last">Tgl Posting</noinput>
		<noinput name="sources">Sources</noinput>
		<noinput name="deskripsi">Deskripsi</noinput>
		<param name="PAGETITLE">Add Article (nextpage)</param>
		<param name="ACT">act_add</param>
	</section>

</autoweb>
<!-- vim: set syntax=xml : */ ?>-->
