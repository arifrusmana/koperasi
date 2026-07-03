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
title="Data Barang Koperasi" 
style="width:auto; height: auto;" 
url="<?php echo site_url('data_barang/ajaxList'); ?>" 
pagination="true" rownumbers="true" 
fitColumns="true" singleSelect="true" collapsible="true"
sortName="id" sortOrder="asc"
toolbar="#tb"
striped="true">
<thead>
	<tr>
		<th data-options="field:'id', sortable:'true',halign:'center', align:'center'" hidden="true">ID</th>
		<th data-options="field:'id_txt', width:'15', halign:'center', align:'center'">ID Barang</th>
		<th data-options="field:'nm_barang', width:'40',halign:'center', align:'left'">Nama Barang</th>
		<th data-options="field:'type', width:'15',halign:'center', align:'center'">Tipe</th>
		<th data-options="field:'merk', width:'15',halign:'center', align:'left'">Merk</th>
		<th data-options="field:'harga', width:'15', halign:'center', align:'right'">Harga</th>
		<th data-options="field:'jml_brg', width:'10', halign:'center', align:'center'">Stok</th>
		<th data-options="field:'ket', width:'25', halign:'center', align:'left'">Keterangan</th>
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
				<td>Nama Barang</td>
				<td>:</td>
				<td>
					<input id="nm_barang" name="nm_barang" class="easyui-validatebox" required="true" style="width:200px; height:20px">
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Tipe</td>
				<td>:</td>
				<td>
					<input id="type" name="type" style="width:200px; height:20px">
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Merk</td>
				<td>:</td>
				<td>
					<input id="merk" name="merk" style="width:200px; height:20px">
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Harga</td>
				<td>:</td>
				<td>
					<input class="easyui-numberbox" id="harga" name="harga" data-options="precision:0,groupSeparator:',',decimalSeparator:'.'" class="easyui-validatebox" required="true" style="width:200px; height:25px" />
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Jumlah Barang (Stok)</td>
				<td>:</td>
				<td>
					<input class="easyui-numberbox" id="jml_brg" name="jml_brg" data-options="precision:0" class="easyui-validatebox" required="true" style="width:200px; height:25px" />
				</td>	
			</tr>
			<tr style="height:35px">
				<td>Keterangan</td>
				<td>:</td>
				<td>
					<input id="ket" name="ket" style="width:200px; height:20px">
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
	$('#dialog-form').dialog('open').dialog('setTitle','Tambah Data Barang');
	$('#form').form('clear');
	url = '<?php echo site_url('data_barang/create'); ?>';
}

function update(){
	var row = jQuery('#dg').datagrid('getSelected');
	if(row){
		jQuery('#dialog-form').dialog('open').dialog('setTitle','Edit Data Barang');
		jQuery('#form').form('load',row);
		// clean formatted numbers
		var clean_harga = row.harga.replace(/,/g, '');
		$('#harga').numberbox('setValue', clean_harga);
		url = '<?php echo site_url('data_barang/update'); ?>/' + row.id;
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
		$.messager.confirm('Konfirmasi','Apakah Anda akan menghapus data barang: <code>' + row.nm_barang + '</code> ?',function(r){  
			if (r){  
				$.ajax({
					type	: "POST",
					url		: "<?php echo site_url('data_barang/delete'); ?>",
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
