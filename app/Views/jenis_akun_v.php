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
title="Data Jenis Akun Koperasi" 
style="width:auto; height: auto;" 
url="<?php echo site_url('jenis_akun/ajaxList'); ?>" 
pagination="true" rownumbers="true" 
fitColumns="true" singleSelect="true" collapsible="true"
sortName="id" sortOrder="asc"
toolbar="#tb"
striped="true">
<thead>
	<tr>
		<th data-options="field:'id', sortable:'true',halign:'center', align:'center'" hidden="true">ID</th>
		<th data-options="field:'kd_aktiva', width:'15', halign:'center', align:'center'">Kode Aktiva</th>
		<th data-options="field:'jns_trans', width:'35', halign:'center', align:'left'">Jenis Transaksi</th>
		<th data-options="field:'akun', width:'15', halign:'center', align:'center'">Tipe Akun</th>
		<th data-options="field:'laba_rugi', width:'15', halign:'center', align:'center'">Laba Rugi</th>
		<th data-options="field:'pemasukan', width:'10', halign:'center', align:'center'">Pemasukan</th>
		<th data-options="field:'pengeluaran', width:'10', halign:'center', align:'center'">Pengeluaran</th>
		<th data-options="field:'aktif', width:'10', halign:'center', align:'center'">Aktif</th>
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
<div id="dialog-form" class="easyui-dialog" show="blind" hide="blind" modal="true" resizable="false" style="width:400px; height:380px; padding-left:20px; padding-top:20px; " closed="true" buttons="#dialog-buttons" style="display: none;">
	<form id="form" method="post" novalidate>
		<table style="height:220px">
			<tr style="height:35px">
				<td>Kode Aktiva</td>
				<td>:</td>
				<td>
					<input id="kd_aktiva" name="kd_aktiva" style="width:200px; height:20px">
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Jenis Transaksi</td>
				<td>:</td>
				<td>
					<input id="jns_trans" name="jns_trans" class="easyui-validatebox" required="true" style="width:200px; height:20px">
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tipe Akun</td>
				<td>:</td>
				<td>
					<select id="akun" name="akun" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Aktiva">Aktiva</option>
						<option value="Pasiva">Pasiva</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Laba Rugi</td>
				<td>:</td>
				<td>
					<select id="laba_rugi" name="laba_rugi" style="width:205px; height:25px">
						<option value="">-- Kosong --</option>
						<option value="PENDAPATAN">PENDAPATAN</option>
						<option value="BIAYA">BIAYA</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Pemasukan</td>
				<td>:</td>
				<td>
					<select id="pemasukan" name="pemasukan" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="N">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Pengeluaran</td>
				<td>:</td>
				<td>
					<select id="pengeluaran" name="pengeluaran" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="N">Tidak</option>
					</select>
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Aktif</td>
				<td>:</td>
				<td>
					<select id="aktif" name="aktif" class="easyui-validatebox" required="true" style="width:205px; height:25px">
						<option value="Y">Ya</option>
						<option value="N">Tidak</option>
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
	$('#dialog-form').dialog('open').dialog('setTitle','Tambah Jenis Akun');
	$('#form').form('clear');
	url = '<?php echo site_url('jenis_akun/create'); ?>';
}

function update(){
	var row = jQuery('#dg').datagrid('getSelected');
	if(row){
		jQuery('#dialog-form').dialog('open').dialog('setTitle','Edit Jenis Akun');
		jQuery('#form').form('load',row);
		url = '<?php echo site_url('jenis_akun/update'); ?>/' + row.id;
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
		$.messager.confirm('Konfirmasi','Apakah Anda akan menghapus jenis akun: <code>' + row.jns_trans + '</code> ?',function(r){  
			if (r){  
				$.ajax({
					type	: "POST",
					url		: "<?php echo site_url('jenis_akun/delete'); ?>",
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
