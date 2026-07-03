<!-- Styler -->
<style type="text/css">
td, div {
	font-family: "Arial","​Helvetica","​sans-serif";
}
.datagrid-header-row * {
	font-weight: bold;
}
.messager-window * a:focus, .messager-window * span:focus {
	color: blue;
	font-weight: bold;
}
.daterangepicker * {
	font-family: "Source Sans Pro","Arial","​Helvetica","​sans-serif";
	box-sizing: border-box;
}
.glyphicon	{font-family: "Glyphicons Halflings"}
</style>

<!-- Data Grid -->
<table id="dg" 
class="easyui-datagrid"
title="Data Kas Koperasi" 
style="width:auto; height: auto;" 
url="<?php echo site_url('jenis_kas/ajaxList'); ?>" 
pagination="true" rownumbers="true" 
fitColumns="true" singleSelect="true" collapsible="true"
sortName="id" sortOrder="asc"
toolbar="#tb"
striped="true">
<thead>
	<tr>
		<th data-options="field:'id', sortable:'true',halign:'center', align:'center'" hidden="true">ID</th>
		<th data-options="field:'nama', width:'25', halign:'center', align:'left'">Nama Kas</th>
		<th data-options="field:'aktif', width:'8', halign:'center', align:'center'">Aktif</th>
		<th data-options="field:'tmpl_simpan', width:'9', halign:'center', align:'center'">Simpanan</th>
		<th data-options="field:'tmpl_penarikan', width:'9', halign:'center', align:'center'">Penarikan</th>
		<th data-options="field:'tmpl_pinjaman', width:'9', halign:'center', align:'center'">Pinjaman</th>
		<th data-options="field:'tmpl_bayar', width:'9', halign:'center', align:'center'">Angsuran</th>
		<th data-options="field:'tmpl_pemasukan', width:'9', halign:'center', align:'center'">Pemasukan</th>
		<th data-options="field:'tmpl_pengeluaran', width:'9', halign:'center', align:'center'">Pengeluaran</th>
		<th data-options="field:'tmpl_transfer', width:'9', halign:'center', align:'center'">Transfer</th>
	</tr>
</thead>
</table>

<!-- Toolbar -->
<div id="tb" style="height: 35px;">
	<div style="vertical-align: middle; display: inline; padding-top: 15px;">
		<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-add" plain="true" onclick="create()">Tambah </a>
		<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-edit" plain="true" onclick="update()">Edit</a>
		<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-cancel" plain="true" onclick="hapus()">Hapus</a>
	</div>
</div>

<!-- Dialog Form -->
<div id="dialog-form" class="easyui-dialog" show="blind" hide="blind" modal="true" resizable="false" style="width:400px; height:450px; padding-left:20px; padding-top:20px; " closed="true" buttons="#dialog-buttons" style="display: none;">
	<form id="form" method="post" novalidate>
		<table style="height:320px">
			<tr style="height:35px">
				<td>Nama Kas</td>
				<td>:</td>
				<td>
					<input id="nama" name="nama" class="easyui-validatebox" required="true" style="width:200px; height:20px">
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Aktif</td>
				<td>:</td>
				<td>
					<select id="aktif" name="aktif" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="T">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tampil di Simpanan</td>
				<td>:</td>
				<td>
					<select id="tmpl_simpan" name="tmpl_simpan" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="T">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tampil di Penarikan</td>
				<td>:</td>
				<td>
					<select id="tmpl_penarikan" name="tmpl_penarikan" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="T">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tampil di Pinjaman</td>
				<td>:</td>
				<td>
					<select id="tmpl_pinjaman" name="tmpl_pinjaman" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="T">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tampil di Angsuran</td>
				<td>:</td>
				<td>
					<select id="tmpl_bayar" name="tmpl_bayar" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="T">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tampil di Pemasukan</td>
				<td>:</td>
				<td>
					<select id="tmpl_pemasukan" name="tmpl_pemasukan" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="T">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tampil di Pengeluaran</td>
				<td>:</td>
				<td>
					<select id="tmpl_pengeluaran" name="tmpl_pengeluaran" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="T">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tampil di Transfer</td>
				<td>:</td>
				<td>
					<select id="tmpl_transfer" name="tmpl_transfer" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="T">Tidak</option>
					</select>
				</td>	
			</tr>
		</table>
	</form>
</div>

<!-- Dialog Button -->
<div id="dialog-buttons">
	<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-ok" onclick="save()">Simpan</a>
	<a href="javascript:void(0)" class="easyui-linkbutton" iconCls="icon-cancel" onclick="javascript:jQuery('#dialog-form').dialog('close')">Batal</a>
</div>

<script type="text/javascript">
var url;

function create(){
	$('#dialog-form').dialog('open').dialog('setTitle','Tambah Data Kas');
	$('#form').form('clear');
	url = '<?php echo site_url('jenis_kas/create'); ?>';
}

function update(){
	var row = jQuery('#dg').datagrid('getSelected');
	if(row){
		jQuery('#dialog-form').dialog('open').dialog('setTitle','Edit Data Kas');
		jQuery('#form').form('load',row);
		url = '<?php echo site_url('jenis_kas/update'); ?>/' + row.id;
	}else {
		$.messager.show({
			title:'<div><i class="fa fa-warning"></i> Peringatan !</div>',
			msg: '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Data harus dipilih terlebih dahulu </div>',
			timeout:2000,
			showType:'slide'
		});
	}
}

function save() {
	var string = $("#form").serialize();
	var isValid = $('#form').form('validate');
	if (isValid) {
		$.ajax({
			type	: "POST",
			url: url,
			data	: string,
			success	: function(result){
				var result = (typeof result === 'string') ? JSON.parse(result) : result;
				$.messager.show({
					title:'<div><i class="fa fa-info"></i> Informasi</div>',
					msg: result.msg,
					timeout:2000,
					showType:'slide'
				});
				if(result.ok) {
					jQuery('#dialog-form').dialog('close');
					$('#dg').datagrid('reload');
				}
			}
		});
	} else {
		$.messager.show({
			title:'<div><i class="fa fa-info"></i> Informasi</div>',
			msg: '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Lengkapi seluruh pengisian data.</div>',
			timeout:2000,
			showType:'slide'
		});
	}
}

function hapus(){  
	var row = $('#dg').datagrid('getSelected');  
	if (row){ 
		$.messager.confirm('Konfirmasi','Apakah Anda akan menghapus data kas: <code>' + row.nama + '</code> ?',function(r){  
			if (r){  
				$.ajax({
					type	: "POST",
					url		: "<?php echo site_url('jenis_kas/delete'); ?>",
					data	: 'id='+row.id,
					success	: function(result){
						var result = (typeof result === 'string') ? JSON.parse(result) : result;
						$.messager.show({
							title:'<div><i class="fa fa-info"></i> Informasi</div>',
							msg: result.msg,
							timeout:2000,
							showType:'slide'
						});
						if(result.ok) {
							$('#dg').datagrid('reload');
						}
					},
					error : function (){
						$.messager.show({
							title:'<div><i class="fa fa-warning"></i> Peringatan !</div>',
							msg: '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Terjadi kesalahan koneksi, silahkan muat ulang !</div>',
							timeout:2000,
							showType:'slide'
						});
					}
				});  
			}  
		}); 
	}  else {
		$.messager.show({
			title:'<div><i class="fa fa-warning"></i> Peringatan !</div>',
			msg: '<div class="text-red"><i class="fa fa-ban"></i> Maaf, Data harus dipilih terlebih dahulu </div>',
			timeout:2000,
			showType:'slide'
		});	
	}
}
</script>
