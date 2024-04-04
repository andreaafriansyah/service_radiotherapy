<?xml version="1.0"?>
<!-- (required to hide content) <?php /* -->
<autoweb>
  <section name="view">
    <sql name="view">SELECT * FROM users</sql>
    <field name="id">Id</field>
    <field name="username" id="id">UserName</field>
    <field name="email">Email</field>
    <field name="password">Password</field>
    <field name="[delete]" delete_id="id"> (cmd) </field>
    <param name="PAGETITLE">View All Forum User</param>
  </section>
  <section name="edit">
    <sql name="edit" id="id">SELECT * FROM users WHERE id='%s'</sql>
    <noinput name="id">Id</noinput>
    <input name="id" type="hidden"></input>
    <input name="username" type="text">Name</input>
    <input name="email" type="text">Email</input>
    <input name="password" type="text">Password</input>
    <param name="PAGETITLE">Edit User</param>
    <param name="ACT">act_edit_user</param>
  </section>
  <section name="saveedit">
    <sql name="saveedit" id="id">SELECT * FROM users WHERE id='%s'</sql>
    <update name="id"></update>
    <update name="username"></update>
    <update name="password"></update>
    <update name="email"></update>
    <param name="CALLER">edituser</param>
  </section>
  <section name="view_category">
    <sql name="view_category">SELECT * FROM kategori</sql>
    <field name="type">Id</field>
    <field name="cat" id="type">Name</field>
    <field name="deskripsi">Description</field>
    <field name="enabled">Enabled</field>
    <field name="[delete]" delete_id="type"> (cmd) </field>
    <param name="PAGETITLE">View All Forum Category</param>
  </section>
  <section name="edit_category">
    <sql name="edit_category" id="type">SELECT * FROM kategori WHERE type='%s'</sql>
    <noinput name="type">Id</noinput>
    <input name="type" type="hidden"></input>
    <input name="cat" type="text">Name</input>
    <input name="deskripsi" type="text">Description</input>
    <input name="enabled" type="text">Enabled</input>
    <param name="PAGETITLE">Edit Category</param>
    <param name="ACT">act_edit_category</param>
  </section>
  <section name="saveedit_category">
    <sql name="saveedit_category" id="type">SELECT * FROM kategori WHERE type='%s'</sql>
    <update name="type"></update>
    <update name="cat"></update>
    <update name="deskripsi"></update>
    <update name="enabled"></update>
    <param name="CALLER">editcategory</param>
  </section>
  <section name="plus_category">
    <sql name="plus_category" id="type">SELECT * FROM kategori</sql>
    <input name="cat" type="text">Name</input>
    <input name="deskripsi" type="text">Description</input>
    <input name="enabled" type="text">Enabled</input>
    <param name="PAGETITLE">Add Forum's Category</param>
    <param name="ACT">act_add_category</param>
  </section>
  <section name="add_save_category">
    <sql name="add_save_category" id="type">SELECT * FROM kategori</sql>
    <update name="cat" type="text">Name</update>
    <update name="deskripsi" type="text">Description</update>
    <update name="enabled" type="text">Enabled</update>
    <param name="PAGETITLE">Add Category</param>
    <param name="ACT">list_category_admin</param>
  </section>
  <section name="view_forum_root">
    <sql name="view_forum_root" id="ftype">SELECT a.msgid,a.title,b.date,a.memid,b.totreply, b.lastmsgid, b.views, a.rootid FROM linux_sec a, rootdo b WHERE a.msgid=a.rootid AND a.msgid=b.msgid AND b.type='%s' ORDER BY a.msgid DESC</sql>
    <field name="msgid">MsgId</field>
    <field name="date">CreatedOn</field>
    <field name="title" id="msgid">Title</field>
    <field name="memid">Sender</field>
    <field name="totreply">Reply</field>
    <field name="views">Hits</field>
    <field name="[delete]" delete_id="msgid"> (cmd) </field>
    <param name="PAGETITLE">View Forum List</param>
  </section>
  <section name="view_forum_child">
    <sql name="view_forum_child" id="msgid">SELECT msgid, title, date, memid, replyid, content,levelid FROM linux_sec WHERE rootid='%s' ORDER BY date</sql>
    <field name="msgid">MsgId</field>
    <field name="date">CreatedOn</field>
    <field name="title">Title</field>
    <field name="memid">Sender</field>
    <field name="[delete]" delete_id="msgid"> (cmd) </field>
    <param name="PAGETITLE">View Forum List</param>
  </section>
</autoweb>
<!-- vim: set syntax=xml : */ ?>-->
