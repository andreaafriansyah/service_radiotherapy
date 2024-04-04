<?xml version="1.0"?>
<!-- (required to hide content) <?php /* -->
<autoweb>
  <section name="edit">
    <sql name="edit" id="kid">SELECT * FROM katalog WHERE kid='%s'</sql>
    <noinput name="kid">ID</noinput>
    <input name="kid" type="hidden"></input>
    <input name="kname" type="text">Name</input>
    <param name="PAGETITLE">Edit Catalog</param>
    <param name="ACT">act_edit</param>
  </section>
  <section name="saveedit">
    <sql name="saveedit" id="kid">SELECT * FROM katalog WHERE kid='%s'</sql>
    <update name="kid"></update>
    <update name="kname"></update>
    <param name="CALLER">editkatalog</param>
  </section>
</autoweb>
<!-- vim: set syntax=xml : */ ?>-->
